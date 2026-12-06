<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Make sure the vehicle belongs to the signed-in user. */
    protected function own(Vehicle $vehicle): Vehicle
    {
        abort_unless($vehicle->user_id === auth()->id(), 404);

        return $vehicle;
    }

    /** Vehicle chosen via ?vehicle= or form field, verified to be the user's. */
    protected function vehicleFromRequest(Request $request, string $key = 'vehicle_id'): ?Vehicle
    {
        $id = $request->input($key) ?? $request->query('vehicle');

        return $id ? $this->own(Vehicle::findOrFail($id)) : null;
    }
}
