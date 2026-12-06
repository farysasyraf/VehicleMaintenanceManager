<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceSchedule;
use App\Models\ServiceType;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Validation\Validator;

class ScheduleController extends Controller
{
    public function store(Request $request, Vehicle $vehicle)
    {
        $this->own($vehicle);
        $data = $this->validated($request);

        $type = ServiceType::availableTo($request->user())->findOrFail($request->integer('service_type_id'));

        if ($vehicle->schedules()->where('service_type_id', $type->id)->exists()) {
            return back()->withErrors(['service_type_id' => "{$type->name} is already on this vehicle's schedule."]);
        }

        $vehicle->addSchedule($type, $data);

        return redirect()->to(route('vehicles.show', $vehicle).'#schedule')->with('ok', "{$type->name} added to the schedule.");
    }

    public function update(Request $request, MaintenanceSchedule $schedule)
    {
        $vehicle = $this->own($schedule->vehicle);
        $data = $this->validated($request, false);
        $data['active'] = $request->boolean('active', true);
        $schedule->update($data);

        return redirect()->to(route('vehicles.show', $vehicle).'#schedule')->with('ok', "{$schedule->serviceType->name} schedule updated.");
    }

    public function destroy(MaintenanceSchedule $schedule)
    {
        $vehicle = $this->own($schedule->vehicle);
        $name = $schedule->serviceType->name;
        $schedule->delete();

        return redirect()->to(route('vehicles.show', $vehicle).'#schedule')->with('ok', "{$name} removed from the schedule.");
    }

    /** Add several preset templates at once. */
    public function presets(Request $request, Vehicle $vehicle)
    {
        $this->own($vehicle);
        $ids = (array) $request->input('presets', []);
        $added = 0;

        foreach (ServiceType::availableTo($request->user())->whereIn('id', $ids)->get() as $type) {
            $added += $vehicle->addSchedule($type)->wasRecentlyCreated ? 1 : 0;
        }

        return redirect()->to(route('vehicles.show', $vehicle).'#schedule')->with('ok', "{$added} template(s) added.");
    }

    private function validated(Request $request, bool $creating = true): array
    {
        $rules = [
            'interval_km' => ['nullable', 'integer', 'min:100', 'max:1000000'],
            'interval_months' => ['nullable', 'integer', 'min:1', 'max:240'],
            'last_done_km' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'last_done_on' => ['nullable', 'date', 'before_or_equal:today'],
            'due_soon_km' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'due_soon_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
        if ($creating) {
            $rules['service_type_id'] = ['required', 'integer'];
        }

        $validator = validator($request->all(), $rules);
        $validator->after(function (Validator $v) use ($request) {
            if (! $request->filled('interval_km') && ! $request->filled('interval_months')) {
                $v->errors()->add('interval_km', 'Set an interval in km, in months, or both.');
            }
        });
        $data = $validator->validate();

        // Blank warning windows: scale them to the interval.
        $auto = \App\Models\MaintenanceSchedule::thresholdsFor($data['interval_km'] ?? null, $data['interval_months'] ?? null);
        $data['due_soon_km'] = $data['due_soon_km'] ?? $auto['due_soon_km'];
        $data['due_soon_days'] = $data['due_soon_days'] ?? $auto['due_soon_days'];
        unset($data['service_type_id']);

        return $data;
    }
}
