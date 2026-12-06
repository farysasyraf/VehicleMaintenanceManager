<?php

namespace Tests\Feature;

use App\Models\ServiceType;
use App\Models\User;
use App\Support\Notifications\PhoneNotifier;
use App\Support\Notifications\PhoneReminders;
use Database\Seeders\ServiceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FakePhone implements PhoneNotifier
{
    public array $scheduled = [];

    public int $cancelAlls = 0;

    public int $permissionRequests = 0;

    public function __construct(public bool $onPhone = true, public ?string $status = 'granted') {}

    public function available(): bool { return $this->onPhone; }

    public function schedule(string $id, string $title, string $body, int $at): void
    {
        $this->scheduled[$id] = compact('title', 'body', 'at');
    }

    public function cancelAll(): void { $this->cancelAlls++; $this->scheduled = []; }

    public function requestPermission(): void { $this->permissionRequests++; }

    public function permission(): ?string { return $this->onPhone ? $this->status : null; }
}

class PhoneNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private FakePhone $phone;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ServiceTypeSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-06 14:00', config('app.timezone')));
        $this->phone = new FakePhone;
        $this->app->instance(PhoneNotifier::class, $this->phone);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function userWithReminders(array $userAttrs = []): array
    {
        $user = User::factory()->create(array_merge(['phone_notifications' => true, 'notify_time' => '09:00'], $userAttrs));
        $vehicle = $user->vehicles()->create(['make' => 'Yamaha', 'model' => 'Y15ZR', 'type' => 'motorcycle', 'odometer' => 10000]);
        $oil = ServiceType::where('name', 'Engine oil')->first();
        $spark = ServiceType::where('name', 'Spark plugs')->first();
        // Due by time in ~2 months (ok now): expect "coming up" + "due".
        $vehicle->addSchedule($oil, ['interval_km' => null, 'interval_months' => 6, 'last_done_on' => now()->subMonths(4)->toDateString(), 'last_done_km' => 9000]);
        // Overdue: expect three weekly nudges.
        $vehicle->addSchedule($spark, ['interval_km' => null, 'interval_months' => 12, 'last_done_on' => now()->subMonths(14)->toDateString(), 'last_done_km' => 1000]);
        $vehicle->documents()->create(['type' => 'road_tax', 'expires_on' => now()->addDays(40)->toDateString(), 'remind_days_before' => 30]);

        return [$user, $vehicle];
    }

    public function test_plan_covers_coming_up_due_overdue_and_document_expiry_at_the_chosen_time(): void
    {
        [$user] = $this->userWithReminders();
        $plan = app(PhoneReminders::class)->plan($user)->keyBy('id');

        $ids = $plan->keys()->map(fn ($id) => preg_replace('/^[sd]\d+-/', '', $id))->all();
        foreach (['soon', 'due', 'overdue0', 'overdue1', 'overdue2', 'remind', 'week', 'today'] as $kind) {
            $this->assertContains($kind, $ids, "missing $kind");
        }

        // Every notification is in the future, at 9:00, in order.
        $times = $plan->pluck('at');
        $this->assertTrue($times->every(fn ($t) => $t->greaterThan(now()) && $t->format('H:i') === '09:00'));
        $this->assertSame($times->map->getTimestamp()->sort()->values()->all(), $times->map->getTimestamp()->values()->all());

        // It's 2pm, so the first overdue nudge is tomorrow at 9.
        $overdue = $plan->first(fn ($n, $id) => str_ends_with($id, 'overdue0'));
        $this->assertSame('2026-12-07 09:00', $overdue['at']->format('Y-m-d H:i'));
        $this->assertSame('Overdue: Spark plugs', $overdue['title']);
        $this->assertStringContainsString('Y15ZR', $overdue['body']);

        $road = $plan->first(fn ($n, $id) => str_ends_with($id, 'remind'));
        $this->assertSame(now()->addDays(10)->format('Y-m-d').' 09:00', $road['at']->format('Y-m-d H:i'));
    }

    public function test_categories_can_be_switched_off(): void
    {
        [$user] = $this->userWithReminders(['notify_documents' => false]);
        $this->assertTrue(app(PhoneReminders::class)->plan($user)->every(fn ($n) => str_starts_with($n['id'], 's')));

        $user->update(['notify_documents' => true, 'notify_services' => false]);
        $this->assertTrue(app(PhoneReminders::class)->plan($user->fresh())->every(fn ($n) => str_starts_with($n['id'], 'd')));
    }

    public function test_turning_on_asks_permission_and_schedules_turning_off_cancels(): void
    {
        [$user] = $this->userWithReminders(['phone_notifications' => false]);

        $this->actingAs($user)->get(route('settings.notifications'))->assertOk()->assertSee('Phone notifications');
        $this->assertSame([], $this->phone->scheduled);

        $this->actingAs($user)->put(route('settings.notifications.update'), [
            'phone_notifications' => 1, 'notify_time' => '08:30', 'notify_services' => 1, 'notify_documents' => 1,
        ])->assertRedirect(route('settings.notifications'))->assertSessionHas('ok', 'Saved. Your reminders are scheduled on this phone.');

        $this->assertSame(1, $this->phone->permissionRequests);
        $this->assertNotEmpty($this->phone->scheduled);
        $this->assertTrue(collect($this->phone->scheduled)->every(fn ($n) => Carbon::createFromTimestamp($n['at'], config('app.timezone'))->format('H:i') === '08:30'));
        $this->assertTrue(collect(array_keys($this->phone->scheduled))->every(fn ($id) => str_starts_with($id, 'garage-')));

        // The settings page previews what's coming.
        $this->actingAs($user)->get(route('settings.notifications'))->assertSee('Overdue: Spark plugs')->assertSee('Send a test');

        $this->actingAs($user)->put(route('settings.notifications.update'), ['phone_notifications' => 0, 'notify_time' => '08:30']);
        $this->assertSame([], $this->phone->scheduled);
    }

    public function test_saving_data_reschedules_and_unchanged_data_does_not(): void
    {
        [$user, $vehicle] = $this->userWithReminders();
        $sync = app(PhoneReminders::class);
        $sync->sync($user);
        $before = $this->phone->cancelAlls;

        // Nothing changed: no rescheduling.
        $sync->sync($user->fresh());
        $this->assertSame($before, $this->phone->cancelAlls);

        // Logging the overdue service (a change) reschedules; its overdue nudges go away.
        $spark = ServiceType::where('name', 'Spark plugs')->first();
        $this->actingAs($user)->post(route('services.store'), [
            'vehicle_id' => $vehicle->id, 'performed_on' => now()->toDateString(), 'odometer' => 10000,
            'title' => 'Spark plug', 'types' => [$spark->id], 'cost_parts' => 0, 'cost_labour' => 0,
        ])->assertSessionHasNoErrors();
        $this->assertGreaterThan($before, $this->phone->cancelAlls);
        $this->assertEmpty(array_filter(array_keys($this->phone->scheduled), fn ($id) => str_contains($id, 'overdue')));
    }

    public function test_on_a_computer_nothing_is_scheduled_and_the_page_explains(): void
    {
        $this->phone->onPhone = false;
        [$user] = $this->userWithReminders();

        $this->actingAs($user)->get(route('settings.notifications'))->assertSee('Garage Log phone app');
        $this->actingAs($user)->post(route('settings.notifications.test'))->assertSessionHasErrors('test');
        $this->assertSame([], $this->phone->scheduled);
        $this->assertSame(0, $this->phone->cancelAlls);
    }

    public function test_blocked_permission_shows_how_to_allow_it(): void
    {
        $this->phone->status = 'denied';
        [$user] = $this->userWithReminders();

        $this->actingAs($user)->get(route('settings.notifications'))->assertSee('Notifications are blocked for Garage Log');
    }

    public function test_reminders_page_offers_to_turn_notifications_on(): void
    {
        [$user] = $this->userWithReminders(['phone_notifications' => false]);
        $this->actingAs($user)->get(route('alerts'))->assertSee('Phone notifications are off')->assertSee('Turn on');
    }

    public function test_reminders_at_the_same_moment_become_one_notification(): void
    {
        [$user, $vehicle] = $this->userWithReminders(['notify_documents' => false]);
        $vehicle->addSchedule(ServiceType::where('name', 'Air filter')->first(),
            ['interval_km' => null, 'interval_months' => 12, 'last_done_on' => now()->subMonths(13)->toDateString(), 'last_done_km' => 1000]);
        $other = $user->vehicles()->create(['make' => 'Perodua', 'model' => 'Myvi', 'odometer' => 50000]);
        $other->addSchedule(ServiceType::where('name', 'Coolant')->first(),
            ['interval_km' => null, 'interval_months' => 24, 'last_done_on' => now()->subMonths(30)->toDateString(), 'last_done_km' => 1000]);

        $sent = app(PhoneReminders::class)->notifications($user->fresh());
        $tomorrow9 = $sent->first(fn ($n) => $n['at']->format('Y-m-d H:i') === '2026-12-07 09:00');

        $this->assertSame('3 reminders for your vehicles', $tomorrow9['title']);
        $this->assertStringContainsString('• Overdue: Spark plugs — Yamaha Y15ZR', $tomorrow9['body']);
        $this->assertStringContainsString('• Overdue: Coolant — Perodua Myvi', $tomorrow9['body']);
        // One notification per moment.
        $this->assertSame($sent->count(), $sent->pluck('at')->map->getTimestamp()->unique()->count());
    }
}
