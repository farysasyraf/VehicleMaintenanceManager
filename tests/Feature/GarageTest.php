<?php

namespace Tests\Feature;

use App\Models\MaintenanceSchedule;
use App\Models\ServiceType;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Alerts;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ServiceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GarageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ServiceTypeSeeder::class);
        Alerts::flush();
    }

    private function vehicleWithSchedule(int $odo, array $schedule): array
    {
        $user = User::factory()->create();
        $vehicle = $user->vehicles()->create(['make' => 'Perodua', 'model' => 'Myvi', 'odometer' => $odo]);
        $type = ServiceType::where('name', 'Engine oil')->first();
        $s = $vehicle->schedules()->create(array_merge(['service_type_id' => $type->id], $schedule));

        return [$user, $vehicle->fresh(), $s->fresh()];
    }

    public function test_status_ok_due_soon_and_overdue_by_km(): void
    {
        [, , $s] = $this->vehicleWithSchedule(52000, ['interval_km' => 5000, 'last_done_km' => 50000, 'last_done_on' => now()->subDays(10)]);
        $this->assertSame('ok', $s->status()->state);
        $this->assertSame(3000, $s->status()->kmRemaining);

        [, , $s] = $this->vehicleWithSchedule(54500, ['interval_km' => 5000, 'last_done_km' => 50000, 'last_done_on' => now()->subDays(10)]);
        $this->assertSame('due_soon', $s->status()->state);

        [, , $s] = $this->vehicleWithSchedule(55001, ['interval_km' => 5000, 'last_done_km' => 50000, 'last_done_on' => now()->subDays(10)]);
        $this->assertSame('overdue', $s->status()->state);
        $this->assertSame('km', $s->status()->trigger);
    }

    public function test_whichever_comes_first_time_beats_km(): void
    {
        // Barely driven, but 7 months since an every-6-months item.
        [, , $s] = $this->vehicleWithSchedule(50100, ['interval_km' => 5000, 'interval_months' => 6, 'last_done_km' => 50000, 'last_done_on' => now()->subMonths(7)]);
        $st = $s->status();
        $this->assertSame('overdue', $st->state);
        $this->assertSame('time', $st->trigger);
        $this->assertSame(4900, $st->kmRemaining);
    }

    public function test_no_baseline_is_unknown(): void
    {
        [, , $s] = $this->vehicleWithSchedule(50000, ['interval_km' => 5000, 'interval_months' => 6]);
        $this->assertSame('unknown', $s->status()->state);
    }

    public function test_mileage_prediction_makes_item_due_soon(): void
    {
        [, $vehicle, $s] = $this->vehicleWithSchedule(0, ['interval_km' => 5000, 'interval_months' => 12, 'last_done_km' => 50000, 'last_done_on' => now()->subDays(60), 'due_soon_km' => 500]);
        // 100 km/day: 3,000 km in the last 30 days.
        $vehicle->recordOdometer(51000, now()->subDays(30));
        $vehicle->recordOdometer(54000, now());
        $s = MaintenanceSchedule::find($s->id);

        $st = $s->status();
        $this->assertSame(1000, $st->kmRemaining);           // above the 500 km warn thresholdâ€¦
        $this->assertSame('due_soon', $st->state);            // â€¦but predicted within 10 days
        $this->assertSame('estimate', $st->trigger);
        $this->assertTrue($st->effectiveDueDate->isSameDay(now()->addDays(10)));
    }

    public function test_odometer_never_goes_backwards(): void
    {
        [, $vehicle] = $this->vehicleWithSchedule(50000, ['interval_km' => 5000, 'last_done_km' => 50000]);
        $vehicle->recordOdometer(49000, now());
        $this->assertSame(50000, $vehicle->fresh()->odometer);
        $this->assertSame(1, $vehicle->odometerReadings()->count());
    }

    public function test_logging_a_service_resets_schedule_and_bumps_odometer(): void
    {
        Storage::fake('public');
        [$user, $vehicle, $s] = $this->vehicleWithSchedule(55500, ['interval_km' => 5000, 'interval_months' => 6, 'last_done_km' => 50000, 'last_done_on' => now()->subMonths(7)]);
        $this->assertSame('overdue', $s->status()->state);

        $oil = ServiceType::where('name', 'Engine oil')->first();
        $filter = ServiceType::where('name', 'Oil filter')->first();

        $this->actingAs($user)->post(route('services.store'), [
            'vehicle_id' => $vehicle->id,
            'performed_on' => now()->toDateString(),
            'odometer' => 56000,
            'cost' => 180,
            'types' => [$oil->id, $filter->id],
            'create_schedules' => 1,
            'files' => [UploadedFile::fake()->image('receipt.jpg')],
        ])->assertRedirect(route('vehicles.show', $vehicle));

        $s = MaintenanceSchedule::find($s->id);
        $this->assertSame(56000, $s->last_done_km);
        $this->assertSame('ok', $s->status()->state);
        $this->assertSame(56000, $vehicle->fresh()->odometer);

        // Oil filter wasn't scheduled â€” it was created from the preset defaults.
        $this->assertDatabaseHas('maintenance_schedules', ['vehicle_id' => $vehicle->id, 'service_type_id' => $filter->id, 'last_done_km' => 56000]);

        $record = $vehicle->serviceRecords()->first();
        $this->assertSame('Engine oil + Oil filter', $record->title);
        $this->assertCount(1, $record->attachments);
        Storage::disk('public')->assertExists($record->attachments->first()->path);

        // Deleting the record re-derives from remaining history (none) â€” keeps values.
        $this->actingAs($user)->delete(route('services.destroy', $record))->assertRedirect();
        $this->assertDatabaseCount('service_records', 0);
    }

    public function test_older_service_does_not_override_newer_baseline(): void
    {
        [$user, $vehicle, $s] = $this->vehicleWithSchedule(60000, ['interval_km' => 5000, 'last_done_km' => 58000, 'last_done_on' => now()->subDays(20)]);
        $oil = ServiceType::where('name', 'Engine oil')->first();

        $this->actingAs($user)->post(route('services.store'), [
            'vehicle_id' => $vehicle->id, 'performed_on' => now()->subYear()->toDateString(),
            'odometer' => 40000, 'types' => [$oil->id],
        ]);

        $this->assertSame(58000, $s->fresh()->last_done_km);
    }

    public function test_users_cannot_see_each_others_vehicles(): void
    {
        [, $vehicle] = $this->vehicleWithSchedule(1000, ['interval_km' => 5000]);
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('vehicles.show', $vehicle))->assertNotFound();
        $this->actingAs($other)->post(route('vehicles.odometer', $vehicle), ['odometer' => 2000])->assertNotFound();
        $this->actingAs($other)->post(route('services.store'), ['vehicle_id' => $vehicle->id, 'performed_on' => now()->toDateString(), 'types' => [1]])->assertNotFound();
    }

    public function test_fuel_economy_between_full_tanks(): void
    {
        [$user, $vehicle] = $this->vehicleWithSchedule(10000, ['interval_km' => 5000]);
        foreach ([[10000, 30, true], [10200, 10, false], [10500, 20, true]] as [$odo, $l, $full]) {
            $this->actingAs($user)->post(route('fuel.store'), [
                'vehicle_id' => $vehicle->id, 'filled_on' => now()->toDateString(), 'odometer' => $odo,
                'litres' => $l, 'price_per_litre' => 2.05, 'full_tank' => $full ? 1 : 0,
            ])->assertRedirect();
        }

        $e = \App\Models\FuelLog::economy($vehicle->fuelLogs()->get());
        $this->assertSame(500, $e['distance']);
        $this->assertEquals(16.67, $e['km_per_l']); // 500 km / 30 L
        $this->assertEquals(123, $vehicle->fuelLogs()->sum('total_cost'));
        $this->assertSame(10500, $vehicle->fresh()->odometer);
    }

    public function test_every_page_renders_with_demo_data(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'demo@garage.test')->first();
        $vehicle = $user->vehicles()->first();
        $record = $vehicle->serviceRecords()->first();
        $doc = $vehicle->documents()->first();
        $fuel = $vehicle->fuelLogs()->first();

        $pages = [
            route('dashboard'), route('alerts'), route('vehicles.index'), route('vehicles.create'),
            route('vehicles.show', $vehicle), route('vehicles.edit', $vehicle), route('vehicles.report', $vehicle),
            route('services.index'), route('services.index', ['q' => 'oil', 'vehicle' => $vehicle->id]),
            route('services.create'), route('services.edit', $record),
            route('fuel.index'), route('fuel.index', ['vehicle' => $vehicle->id, 'edit' => $fuel->id]),
            route('documents.index'), route('documents.index', ['edit' => $doc->id]),
            route('expenses.index'), route('expenses.index', ['year' => now()->year, 'vehicle' => $vehicle->id]),
            route('service-types.index'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }

        $this->actingAs($user)->get(route('services.export'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertGreaterThan(0, Alerts::for($user)->where('state', 'overdue')->count());
        $this->artisan('garage:remind', ['--dry' => true])->assertSuccessful();
    }

    public function test_motorcycle_gets_bike_presets_intervals_and_scaled_warnings(): void
    {
        $user = User::factory()->create();
        $ids = ServiceType::whereIn('name', ['Engine oil', 'Chain clean & lube', 'Cabin (A/C) filter'])->pluck('id', 'name');

        $this->actingAs($user)->post(route('vehicles.store'), [
            'type' => 'motorcycle', 'make' => 'Yamaha', 'model' => 'Y15ZR', 'odometer' => 20000, 'engine_cc' => 150,
            'presets' => $ids->values()->all(),
        ])->assertRedirect();

        $bike = Vehicle::first();
        $this->assertSame('motorcycle', $bike->type);
        $this->assertTrue($bike->isTwoWheeler());

        // Cabin filter is car-only, so it is skipped.
        $this->assertSame(2, $bike->schedules()->count());

        $oil = $bike->schedules()->where('service_type_id', $ids['Engine oil'])->first();
        $this->assertSame(3000, $oil->interval_km);       // bike interval, not the car's 5,000
        $this->assertSame(4, $oil->interval_months);

        $chain = $bike->schedules()->where('service_type_id', $ids['Chain clean & lube'])->first();
        $this->assertSame(500, $chain->interval_km);
        $this->assertSame(100, $chain->due_soon_km);      // not the 1,000 km that would make it always "due soon"
        $this->assertSame(6, $chain->due_soon_days);

        // Freshly lubed chain is OK, not due soon.
        $chain->update(['last_done_km' => 20000, 'last_done_on' => now()]);
        $this->assertSame('ok', MaintenanceSchedule::find($chain->id)->status()->state);
    }

    public function test_log_service_preselects_vehicle_and_shows_its_jobs(): void
    {
        $user = User::factory()->create();
        $user->vehicles()->create(['type' => 'car', 'make' => 'Perodua', 'model' => 'Myvi']);
        $bike = $user->vehicles()->create(['type' => 'motorcycle', 'make' => 'Yamaha', 'model' => 'Y15ZR']);

        $html = $this->actingAs($user)->get(route('services.create', ['vehicle' => $bike->id]))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/value="'.$bike->id.'" data-type="motorcycle"\s+selected/', $html);
        // Car-only job is rendered hidden; chain job is visible.
        $this->assertMatchesRegularExpression('/data-applies="car"\s+hidden/', $html);
        $this->assertDoesNotMatchRegularExpression('/data-applies="motorcycle"\s+hidden/', $html);
    }

    public function test_job_types_are_filtered_by_vehicle_type(): void
    {
        $forScooter = ServiceType::forVehicleType('scooter')->pluck('name');
        $this->assertContains('CVT drive belt', $forScooter);
        $this->assertContains('Engine oil', $forScooter);
        $this->assertNotContains('Chain clean & lube', $forScooter);
        $this->assertNotContains('Timing belt', $forScooter);

        $forCar = ServiceType::forVehicleType('car')->pluck('name');
        $this->assertContains('Tyre rotation', $forCar);
        $this->assertNotContains('Fork oil', $forCar);
    }

    public function test_logging_bike_service_creates_schedule_with_bike_interval(): void
    {
        $user = User::factory()->create();
        $scooter = $user->vehicles()->create(['type' => 'scooter', 'make' => 'Yamaha', 'model' => 'NVX', 'odometer' => 8000]);
        $belt = ServiceType::where('name', 'CVT drive belt')->first();
        $oil = ServiceType::where('name', 'Engine oil')->first();

        $this->actingAs($user)->post(route('services.store'), [
            'vehicle_id' => $scooter->id, 'performed_on' => now()->toDateString(), 'odometer' => 8000,
            'types' => [$belt->id, $oil->id], 'create_schedules' => 1,
        ])->assertRedirect();

        $this->assertSame(20000, $scooter->schedules()->where('service_type_id', $belt->id)->value('interval_km'));
        $this->assertSame(3000, $scooter->schedules()->where('service_type_id', $oil->id)->value('interval_km'));
    }

    public function test_guest_is_sent_to_login_and_can_register(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();

        $this->post(route('register'), [
            'name' => 'Asyraf', 'email' => 'me@example.test', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ])->assertRedirect(route('vehicles.create'));

        $this->post(route('vehicles.store'), [
            'make' => 'Honda', 'model' => 'City', 'odometer' => 12000, 'plate_number' => 'vab 12',
            'presets' => ServiceType::whereIn('name', ['Engine oil', 'Tyre rotation'])->pluck('id')->all(),
        ])->assertRedirect();

        $v = Vehicle::first();
        $this->assertSame('VAB 12', $v->plate_number);
        $this->assertSame(12000, $v->odometer);
        $this->assertSame(2, $v->schedules()->count());
    }

    public function test_photo_can_be_added_from_card_resized_replaced_and_removed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $vehicle = $user->vehicles()->create(['make' => 'Yamaha', 'model' => 'Y15ZR', 'type' => 'motorcycle', 'odometer' => 1000]);

        $this->actingAs($user)->get(route('vehicles.index'))->assertOk()->assertSee('Add photo');

        $this->actingAs($user)->from(route('vehicles.index'))
            ->post(route('vehicles.photo', $vehicle), ['photo' => UploadedFile::fake()->image('bike.jpg', 4000, 3000)])
            ->assertRedirect(route('vehicles.index'))->assertSessionHas('ok');

        $first = $vehicle->fresh()->photo_path;
        $this->assertNotNull($first);
        Storage::disk('public')->assertExists($first);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($first));
        $this->assertSame([1600, 1200], [$w, $h], 'Large photos are shrunk to 1600px on the long edge');

        $this->actingAs($user)->get(route('vehicles.index'))->assertSee('Change photo')
            ->assertSee($vehicle->fresh()->photo_url, false)
            ->assertDontSee('/storage/', false);

        // The photo is served by a route (works in the phone app), only to its owner.
        $this->actingAs($user)->get($vehicle->fresh()->photo_url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs(User::factory()->create())->get(route('vehicles.photo.show', $vehicle))->assertNotFound();

        // Replacing deletes the old file.
        $this->actingAs($user)->post(route('vehicles.photo', $vehicle), ['photo' => UploadedFile::fake()->image('new.png', 800, 600)]);
        $second = $vehicle->fresh()->photo_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        // Not a photo / too big are rejected.
        $this->actingAs($user)->post(route('vehicles.photo', $vehicle), ['photo' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('photo');
        $this->actingAs($user)->post(route('vehicles.photo', $vehicle), ['photo' => UploadedFile::fake()->image('huge.jpg')->size(12000)])
            ->assertSessionHasErrors('photo');
        $this->assertSame($second, $vehicle->fresh()->photo_path);

        // Someone else can't change or remove it.
        $other = User::factory()->create();
        $this->actingAs($other)->post(route('vehicles.photo', $vehicle), ['photo' => UploadedFile::fake()->image('x.jpg')])->assertNotFound();
        $this->actingAs($other)->delete(route('vehicles.photo.destroy', $vehicle))->assertNotFound();

        $this->actingAs($user)->delete(route('vehicles.photo.destroy', $vehicle))->assertRedirect();
        $this->assertNull($vehicle->fresh()->photo_path);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_same_form_submitted_twice_only_saves_once(): void
    {
        $user = User::factory()->create();
        $form = ['type' => 'car', 'make' => 'Perodua', 'model' => 'Axia', 'odometer' => 15000, '_once' => 'a1b2c3d4-e5f6-4a7b-8c9d-0123456789ab'];

        $first = $this->actingAs($user)->post(route('vehicles.store'), $form);
        $second = $this->actingAs($user)->post(route('vehicles.store'), $form);

        $this->assertSame(1, $user->vehicles()->count());
        $second->assertRedirect($first->headers->get('Location'));

        // A new token is a new submission.
        $this->actingAs($user)->post(route('vehicles.store'), ['_once' => 'ffffffff-0000-4000-8000-000000000001'] + $form);
        $this->assertSame(2, $user->vehicles()->count());

        // A failed submission can be fixed and re-sent with the same token.
        $bad = ['type' => 'car', 'make' => '', 'model' => 'X', '_once' => 'eeeeeeee-0000-4000-8000-000000000002'];
        $this->actingAs($user)->post(route('vehicles.store'), $bad)->assertSessionHasErrors('make');
        $this->actingAs($user)->post(route('vehicles.store'), ['make' => 'Proton'] + $bad + ['odometer' => 100]);
        $this->assertSame(3, $user->vehicles()->count());
    }

    public function test_lower_mileage_asks_then_corrects_a_typo(): void
    {
        $user = User::factory()->create();
        $vehicle = $user->vehicles()->create(['make' => 'Honda', 'model' => 'City', 'odometer' => 0]);
        $vehicle->recordOdometer(120000, now()->subDays(3)); // typo: meant 12,000

        // A lower number in the normal "new reading" field is refused with a pointer to the fix option.
        $this->actingAs($user)->post(route('vehicles.odometer', $vehicle), ['odometer' => 12500])
            ->assertSessionHasErrors(['odometer' => '12,500 km is lower than the current 120,000 km. To fix a typo, open Update mileage and use "Typed the wrong mileage? Fix it".']);
        $this->assertSame(120000, $vehicle->fresh()->odometer);

        // The dialog has both parts.
        $this->actingAs($user)->get(route('vehicles.index'))
            ->assertSee('New odometer reading')->assertSee('Typed the wrong mileage?')->assertSee('Fix mileage');

        // The typo-fix field sets it directly and removes the wrong reading.
        $this->actingAs($user)->post(route('vehicles.odometer', $vehicle), ['odometer' => 12500, 'correct' => 1])->assertSessionHas('ok');
        $vehicle->refresh();
        $this->assertSame(12500, $vehicle->odometer);
        $this->assertSame(0, $vehicle->odometerReadings()->where('reading', '>', 12500)->count());

        // A normal higher reading still just updates.
        $this->actingAs($user)->post(route('vehicles.odometer', $vehicle), ['odometer' => 13000]);
        $this->assertSame(13000, $vehicle->fresh()->odometer);

        // The edit form's "Current mileage" field can also lower it (explicit correction).
        $this->actingAs($user)->put(route('vehicles.update', $vehicle), ['make' => 'Honda', 'model' => 'City', 'odometer' => 12900]);
        $this->assertSame(12900, $vehicle->fresh()->odometer);
    }

    public function test_attachments_are_served_to_their_owner_only(): void
    {
        Storage::fake('public');
        [$user, $vehicle] = $this->vehicleWithSchedule(10000, ['interval_km' => 5000]);
        $record = $vehicle->serviceRecords()->create(['title' => 'Oil', 'performed_on' => now()->toDateString(), 'odometer' => 10000]);
        $att = \App\Models\Attachment::storeFor($record, UploadedFile::fake()->image('receipt.jpg'), 'receipts');

        $this->assertStringStartsWith('/attachments/', $att->url);
        $this->actingAs($user)->get($att->url)->assertOk();
        $this->actingAs(User::factory()->create())->get($att->url)->assertNotFound();
    }

    public function test_back_goes_to_the_page_the_form_was_on_not_the_post_address(): void
    {
        // Phone app: after saving, the WebView reports the POST address as the page,
        // so the next form's Referer is POST-only. "_back" carries the real page.
        $user = User::factory()->create();
        $vehicle = $user->vehicles()->create(['make' => 'Honda', 'model' => 'City', 'odometer' => 5000]);
        $postOnly = route('vehicles.odometer', $vehicle);

        $this->actingAs($user)->withHeader('referer', $postOnly)
            ->post($postOnly, ['odometer' => 6000, '_back' => '/vehicles/'.$vehicle->id])
            ->assertRedirect('/vehicles/'.$vehicle->id);

        // Validation errors go back to the real page too.
        $this->actingAs($user)->withHeader('referer', $postOnly)
            ->post($postOnly, ['odometer' => 10, '_back' => '/'])
            ->assertRedirect('/')->assertSessionHasErrors('odometer');

        // Only same-site paths are accepted.
        $this->actingAs($user)->withHeader('referer', route('vehicles.index'))
            ->post($postOnly, ['odometer' => 7000, '_back' => '//evil.example/x'])
            ->assertRedirect(route('vehicles.index'));
    }

    public function test_vehicle_can_be_deleted_from_its_card_with_everything_it_owns(): void
    {
        Storage::fake('public');
        [$user, $vehicle] = $this->vehicleWithSchedule(10000, ['interval_km' => 5000, 'last_done_km' => 8000]);
        $this->actingAs($user)->post(route('vehicles.photo', $vehicle), ['photo' => UploadedFile::fake()->image('car.jpg', 800, 600)]);
        $photo = $vehicle->fresh()->photo_path;
        $vehicle->recordOdometer(10500);
        $record = $vehicle->serviceRecords()->create(['title' => 'Oil', 'performed_on' => now()->toDateString(), 'odometer' => 10000]);
        $receipt = \App\Models\Attachment::storeFor($record, UploadedFile::fake()->image('r.jpg'), 'receipts');

        // The delete button is on the card, the vehicle page and the edit page, behind a confirmation.
        $this->actingAs($user)->get(route('vehicles.index'))
            ->assertSee('data-confirm="Delete Perodua Myvi?"', false)->assertSee('confirm-dlg', false);
        $this->actingAs($user)->get(route('vehicles.show', $vehicle))->assertSee(route('vehicles.destroy', $vehicle), false);
        $this->actingAs($user)->get(route('vehicles.edit', $vehicle))->assertSee('Delete this vehicle');

        // Nobody else can delete it.
        $this->actingAs(User::factory()->create())->delete(route('vehicles.destroy', $vehicle))->assertNotFound();

        $this->actingAs($user)->delete(route('vehicles.destroy', $vehicle))
            ->assertRedirect(route('vehicles.index'))->assertSessionHas('ok');

        $this->assertNull(Vehicle::find($vehicle->id));
        $this->assertSame(0, \App\Models\ServiceRecord::where('vehicle_id', $vehicle->id)->count());
        $this->assertSame(0, MaintenanceSchedule::where('vehicle_id', $vehicle->id)->count());
        $this->assertSame(0, \App\Models\Attachment::whereKey($receipt->id)->count());
        Storage::disk('public')->assertMissing($photo);
        Storage::disk('public')->assertMissing($receipt->path);
    }
}
