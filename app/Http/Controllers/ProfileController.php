<?php

namespace App\Http\Controllers;

use App\Support\VehiclePhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /** Profile pictures are small, square and cropped from the middle. */
    private const AVATAR_EDGE = 512;

    public function edit(Request $request)
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'vehicleCount' => $user->vehicles()->count(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
        ], ['phone.regex' => 'Please enter a phone number using digits, spaces, +, - or brackets.']);

        $user->update($data);

        return redirect()->route('profile')->with('ok', 'Profile saved.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], [
            'current_password.current_password' => 'Your current password isn\'t right.',
            'password.different' => 'Your new password must be different from the current one.',
        ]);

        $request->user()->update(['password' => $request->input('password')]);

        return redirect()->route('profile')->with('ok', 'Password changed.');
    }

    public function photo(Request $request)
    {
        $request->validate(['photo' => VehiclePhoto::RULES], VehiclePhoto::MESSAGES);

        $user = $request->user();
        $old = $user->avatar_path;
        $user->update(['avatar_path' => VehiclePhoto::store($request->file('photo'), 'avatars', self::AVATAR_EDGE, square: true)]);
        VehiclePhoto::delete($old);

        return back()->with('ok', $old ? 'Profile picture updated.' : 'Profile picture added.');
    }

    public function showPhoto(Request $request)
    {
        $path = $request->user()->avatar_path;
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }

    public function removePhoto(Request $request)
    {
        $user = $request->user();
        VehiclePhoto::delete($user->avatar_path);
        $user->update(['avatar_path' => null]);

        return back()->with('ok', 'Profile picture removed.');
    }
}
