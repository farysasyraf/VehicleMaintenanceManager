<?php

namespace App\Http\Controllers;

use App\Models\FuelLog;
use App\Models\ServiceType;
use App\Models\Vehicle;
use App\Support\VehiclePhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VehicleController extends Controller
{
    public function index()
    {
        $vehicles = auth()->user()->vehicles()
            ->with(['schedules.serviceType', 'documents', 'serviceRecords'])
            ->orderByRaw('archived_at is not null')->orderBy('created_at')->get();

        return view('vehicles.index', compact('vehicles'));
    }

    public function create()
    {
        return view('vehicles.form', ['vehicle' => new Vehicle, 'presets' => $this->presets()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['odometer'] = 0;

        $vehicle = $request->user()->vehicles()->create($data);
        $this->savePhoto($request, $vehicle);
        $vehicle->recordOdometer((int) $request->input('odometer'), now(), 'manual');

        // Optional: start a schedule from the chosen preset templates.
        $types = ServiceType::availableTo($request->user())->forVehicleType($vehicle->type)
            ->whereIn('id', (array) $request->input('presets', []))->get();
        foreach ($types as $type) {
            $vehicle->addSchedule($type);
        }

        return redirect()->route('vehicles.show', $vehicle)
            ->with('ok', 'Vehicle added! Tell us when each item was last done so we can remind you at the right time.');
    }

    public function show(Vehicle $vehicle)
    {
        $this->own($vehicle)->load(['schedules.serviceType', 'documents', 'serviceRecords.serviceTypes', 'serviceRecords.attachments']);

        $schedules = $vehicle->schedules->sortBy(fn ($s) => ($s->active ? '0' : '1').$s->status()->sortKey());
        $records = $vehicle->serviceRecords->sortByDesc(fn ($r) => $r->performed_on->format('Ymd').str_pad($r->id, 10, '0', STR_PAD_LEFT));
        $economy = FuelLog::economy($vehicle->fuelLogs()->get());
        $types = ServiceType::availableTo(auth()->user())->forVehicleType($vehicle->type)->get();
        $readings = $vehicle->odometerReadings()->orderByDesc('recorded_on')->orderByDesc('id')->limit(6)->get();

        $totals = [
            'service' => (float) $vehicle->serviceRecords->sum('cost'),
            'fuel' => (float) $vehicle->fuelLogs()->sum('total_cost'),
            'documents' => (float) $vehicle->documents->sum('cost'),
        ];

        return view('vehicles.show', compact('vehicle', 'schedules', 'records', 'economy', 'types', 'readings', 'totals'));
    }

    public function edit(Vehicle $vehicle)
    {
        return view('vehicles.form', ['vehicle' => $this->own($vehicle), 'presets' => collect()]);
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $this->own($vehicle);
        $data = $this->validated($request);
        $vehicle->update($data);
        $this->savePhoto($request, $vehicle);

        if ($request->boolean('remove_photo') && ! $request->hasFile('photo') && $vehicle->photo_path) {
            VehiclePhoto::delete($vehicle->photo_path);
            $vehicle->update(['photo_path' => null]);
        }

        if ($request->filled('odometer') && (int) $request->input('odometer') !== $vehicle->odometer) {
            $km = (int) $request->input('odometer');
            // On the edit form "Current mileage" is explicit, so a lower number is a correction.
            $km < $vehicle->odometer ? $vehicle->correctOdometer($km) : $vehicle->recordOdometer($km, now());
        }

        if ($request->has('archived')) {
            $vehicle->update(['archived_at' => $request->boolean('archived') ? now() : null]);
        }

        return redirect()->route('vehicles.show', $vehicle)->with('ok', 'Vehicle details updated.');
    }

    public function destroy(Vehicle $vehicle)
    {
        $this->own($vehicle);
        VehiclePhoto::delete($vehicle->photo_path);
        foreach ($vehicle->serviceRecords as $r) {
            $r->attachments->each->delete();
        }
        foreach ($vehicle->documents as $d) {
            $d->attachments->each->delete();
        }
        $vehicle->delete();

        return redirect()->route('vehicles.index')->with('ok', 'Vehicle deleted.');
    }

    /** Upload or replace the photo straight from a vehicle card. */
    public function photo(Request $request, Vehicle $vehicle)
    {
        $this->own($vehicle);
        $request->validate(['photo' => VehiclePhoto::RULES], VehiclePhoto::MESSAGES);

        $had = (bool) $vehicle->photo_path;
        $this->savePhoto($request, $vehicle);

        return back()->with('ok', $had ? 'Photo updated.' : 'Photo added to '.$vehicle->display_name.'.');
    }

    public function showPhoto(Vehicle $vehicle)
    {
        $this->own($vehicle);
        abort_unless($vehicle->photo_path && Storage::disk('public')->exists($vehicle->photo_path), 404);

        return Storage::disk('public')->response($vehicle->photo_path, null, [
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }

    public function removePhoto(Vehicle $vehicle)
    {
        $this->own($vehicle);
        VehiclePhoto::delete($vehicle->photo_path);
        $vehicle->update(['photo_path' => null]);

        return back()->with('ok', 'Photo removed.');
    }

    /** Quick odometer update (from dashboard / vehicle page). */
    public function odometer(Request $request, Vehicle $vehicle)
    {
        $this->own($vehicle);
        $data = $request->validate([
            'odometer' => ['required', 'integer', 'min:1', 'max:9999999'],
            'recorded_on' => ['nullable', 'date', 'before_or_equal:today'],
            'correct' => ['nullable', 'boolean'],
        ]);
        $km = (int) $data['odometer'];
        $date = $data['recorded_on'] ?? now();

        if ($request->boolean('correct')) {
            $vehicle->correctOdometer($km, $date);

            return back()->with('ok', 'Mileage corrected to '.number_format($km).' km. Due dates recalculated.');
        }

        if ($km < $vehicle->odometer) {
            // New readings only go up. A lower number is a typo fix, which has its own field.
            throw \Illuminate\Validation\ValidationException::withMessages([
                'odometer' => number_format($km).' km is lower than the current '.number_format($vehicle->odometer)
                    .' km. To fix a typo, open Update mileage and use "Typed the wrong mileage? Fix it".',
            ]);
        }

        $vehicle->recordOdometer($km, $date);

        return back()->with('ok', 'Mileage updated to '.number_format($km).' km. Due dates recalculated.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(Vehicle::TYPES))],
            'engine_cc' => ['nullable', 'integer', 'min:30', 'max:10000'],
            'nickname' => ['nullable', 'string', 'max:60'],
            'make' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:80'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:'.(date('Y') + 1)],
            'plate_number' => ['nullable', 'string', 'max:20'],
            'vin' => ['nullable', 'string', 'max:40'],
            'colour' => ['nullable', 'string', 'max:40'],
            'fuel_type' => ['nullable', 'string', 'max:40'],
            'odometer' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'presets' => ['nullable', 'array'],
        ], VehiclePhoto::MESSAGES);

        $data['type'] = $data['type'] ?? 'car';
        if (! empty($data['plate_number'])) {
            $data['plate_number'] = strtoupper($data['plate_number']);
        }
        if (! empty($data['vin'])) {
            $data['vin'] = strtoupper($data['vin']);
        }

        unset($data['photo'], $data['presets'], $data['odometer']);

        return $data;
    }

    private function savePhoto(Request $request, Vehicle $vehicle): void
    {
        if ($request->hasFile('photo')) {
            $old = $vehicle->photo_path;
            $vehicle->update(['photo_path' => VehiclePhoto::store($request->file('photo'))]);
            VehiclePhoto::delete($old);
        }
    }

    private function presets()
    {
        return ServiceType::availableTo(auth()->user())->get()
            ->filter(fn ($t) => collect(array_keys(Vehicle::TYPES))->contains(fn ($vt) => $t->appliesTo($vt) && $t->hasIntervalFor($vt)))
            ->values();
    }
}
