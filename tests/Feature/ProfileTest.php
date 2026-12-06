<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_shows_details_and_is_linked_from_the_menu(): void
    {
        $this->get(route('profile'))->assertRedirect(route('login'));

        $user = User::factory()->create(['name' => 'Aisyah Rahman', 'phone' => '012-345 6789']);

        $this->actingAs($user)->get(route('alerts'))->assertSee(route('profile', [], false), false);
        $this->actingAs($user)->get(route('profile'))->assertOk()
            ->assertSee('Aisyah Rahman')->assertSee('012-345 6789')
            ->assertSee('AR')            // initials until a picture is added
            ->assertSee('Add a picture');
    }

    public function test_details_can_be_updated_and_validated(): void
    {
        $user = User::factory()->create();
        $taken = User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($user)->put(route('profile.update'), ['name' => 'New Name', 'email' => 'new@example.com', 'phone' => '+60 12-345 6789'])
            ->assertRedirect(route('profile'))->assertSessionHas('ok');
        $user->refresh();
        $this->assertSame(['New Name', 'new@example.com', '+60 12-345 6789'], [$user->name, $user->email, $user->phone]);

        // Keeping your own email is fine; someone else's is not; phone is optional but must look like one.
        $this->actingAs($user)->put(route('profile.update'), ['name' => 'New Name', 'email' => 'new@example.com', 'phone' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->phone);
        $this->actingAs($user)->put(route('profile.update'), ['name' => '', 'email' => $taken->email, 'phone' => 'call me'])
            ->assertSessionHasErrors(['name', 'email', 'phone']);
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)->put(route('profile.password'), ['current_password' => 'wrong', 'password' => 'brand-new-pw', 'password_confirmation' => 'brand-new-pw'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put(route('profile.password'), ['current_password' => 'old-password', 'password' => 'brand-new-pw', 'password_confirmation' => 'typo'])
            ->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));

        $this->actingAs($user)->put(route('profile.password'), ['current_password' => 'old-password', 'password' => 'brand-new-pw', 'password_confirmation' => 'brand-new-pw'])
            ->assertRedirect(route('profile'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('brand-new-pw', $user->fresh()->password));
    }

    public function test_profile_picture_is_cropped_square_served_privately_replaced_and_removed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.photo'), ['photo' => UploadedFile::fake()->image('me.jpg', 3000, 2000)])
            ->assertSessionHasNoErrors()->assertSessionHas('ok');
        $first = $user->fresh()->avatar_path;
        Storage::disk('public')->assertExists($first);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($first));
        $this->assertSame([512, 512], [$w, $h], 'Profile pictures are cropped square and shrunk');

        $url = $user->fresh()->avatar_url;
        $this->actingAs($user->fresh())->get(route('profile'))->assertSee($url, false)->assertSee('Change picture');
        $this->actingAs($user->fresh())->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        // Each user only ever gets their own picture from this address.
        $this->actingAs(User::factory()->create())->get(route('profile.photo.show'))->assertNotFound();

        $this->actingAs($user->fresh())->post(route('profile.photo'), ['photo' => UploadedFile::fake()->image('new.png', 300, 600)]);
        $second = $user->fresh()->avatar_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);

        $this->actingAs($user->fresh())->post(route('profile.photo'), ['photo' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('photo');
        $this->assertSame($second, $user->fresh()->avatar_path);

        $this->actingAs($user->fresh())->delete(route('profile.photo.destroy'))->assertSessionHas('ok');
        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($second);
    }
}
