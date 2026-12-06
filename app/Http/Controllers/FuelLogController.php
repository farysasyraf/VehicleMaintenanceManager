<?php

namespace App\Http\Controllers;

use App\Models\FuelLog;
use Illuminate\Http\Request;

class FuelLogController extends Controller
{
    public function index(Request $request)
    {
        $vehicles = auth()->user()->vehicles()->orderBy('created_at')->get();
        if ($vehicles->isEmpty()) {
            return redirect()->route('vehicles.create');
        }

        $vehicle = $this->vehicleFromRequest($request) ?? $vehicles->first();
        $economy = FuelLog::economy($vehicle->fuelLogs()->get());
        $logs = $economy['logs']->reverse()->values();

        $totals = [
            'litres' => (float) $logs->sum('litres'),
            'cost' => (float) $logs->sum('total_cost'),
            'fills' => $logs->count(),
            'avg_price' => $logs->sum('litres') > 0 ? $logs->sum('total_cost') / $logs->sum('litres') : null,
        ];

        $editing = $request->query('edit') ? $vehicle->fuelLogs()->find($request->query('edit')) : null;

        return view('fuel.index', compact('vehicles', 'vehicle', 'economy', 'logs', 'totals', 'editing'));
    }

    public function store(Request $request)
    {
        $vehicle = $this->vehicleFromRequest($request);
        $data = $this->validated($request);

        $log = $vehicle->fuelLogs()->create($data);
        $vehicle->recordOdometer($log->odometer, $log->filled_on, 'fuel');

        return redirect()->route('fuel.index', ['vehicle' => $vehicle->id])->with('ok', 'Fill-up logged.');
    }

    public function update(Request $request, FuelLog $fuel)
    {
        $vehicle = $this->own($fuel->vehicle);
        $fuel->update($this->validated($request));
        $vehicle->recordOdometer($fuel->odometer, $fuel->filled_on, 'fuel');

        return redirect()->route('fuel.index', ['vehicle' => $vehicle->id])->with('ok', 'Fill-up updated.');
    }

    public function destroy(FuelLog $fuel)
    {
        $vehicle = $this->own($fuel->vehicle);
        $fuel->delete();

        return redirect()->route('fuel.index', ['vehicle' => $vehicle->id])->with('ok', 'Fill-up removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'integer'],
            'filled_on' => ['required', 'date', 'before_or_equal:today'],
            'odometer' => ['required', 'integer', 'min:1', 'max:9999999'],
            'litres' => ['required', 'numeric', 'min:0.1', 'max:2000'],
            'price_per_litre' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'total_cost' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'station' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        // Fill in whichever of price / total is missing.
        if (empty($data['total_cost']) && ! empty($data['price_per_litre'])) {
            $data['total_cost'] = round($data['litres'] * $data['price_per_litre'], 2);
        } elseif (empty($data['price_per_litre']) && ! empty($data['total_cost'])) {
            $data['price_per_litre'] = round($data['total_cost'] / $data['litres'], 3);
        }
        $data['total_cost'] = $data['total_cost'] ?? 0;
        $data['price_per_litre'] = $data['price_per_litre'] ?? 0;
        $data['full_tank'] = $request->boolean('full_tank');
        unset($data['vehicle_id']);

        return $data;
    }
}
