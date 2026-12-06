<?php

namespace App\Http\Controllers;

use App\Models\FuelLog;
use App\Models\ServiceRecord;
use App\Models\ServiceType;
use App\Models\VehicleDocument;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $vehicles = auth()->user()->vehicles()->orderBy('created_at')->get();
        if ($vehicles->isEmpty()) {
            return redirect()->route('vehicles.create');
        }

        $filter = $this->vehicleFromRequest($request);
        $ids = $filter ? collect([$filter->id]) : $vehicles->pluck('id');

        $years = collect();
        $year = $request->query('year', 'all');
        $inYear = fn ($q, $col) => $year === 'all' ? $q : $q->whereYear($col, (int) $year);

        // Unified list of expense lines: date, vehicle_id, category, label, amount.
        $lines = collect();

        $services = $inYear(ServiceRecord::whereIn('vehicle_id', $ids)->with('serviceTypes'), 'performed_on')->get();
        foreach ($services as $r) {
            $lines->push(['date' => $r->performed_on, 'vehicle_id' => $r->vehicle_id,
                'category' => ServiceType::CATEGORIES[$r->category()] ?? 'Other', 'amount' => (float) $r->cost]);
        }

        $fuel = $inYear(FuelLog::whereIn('vehicle_id', $ids), 'filled_on')->get();
        foreach ($fuel as $f) {
            $lines->push(['date' => $f->filled_on, 'vehicle_id' => $f->vehicle_id, 'category' => 'Fuel', 'amount' => (float) $f->total_cost]);
        }

        $docs = $inYear(VehicleDocument::whereIn('vehicle_id', $ids)->whereNotNull('cost')->whereNotNull('issued_on'), 'issued_on')->get();
        foreach ($docs as $d) {
            $lines->push(['date' => $d->issued_on, 'vehicle_id' => $d->vehicle_id, 'category' => $d->type_label, 'amount' => (float) $d->cost]);
        }

        // Years available (from all data, unfiltered by year).
        $years = collect()
            ->merge(ServiceRecord::whereIn('vehicle_id', $ids)->pluck('performed_on'))
            ->merge(FuelLog::whereIn('vehicle_id', $ids)->pluck('filled_on'))
            ->map(fn ($d) => $d->year)->unique()->sortDesc()->values();

        $total = $lines->sum('amount');

        $byVehicle = $lines->groupBy('vehicle_id')->map(fn ($g) => $g->sum('amount'))->sortDesc();
        $byCategory = $lines->groupBy('category')->map(fn ($g) => $g->sum('amount'))->sortDesc();

        // Monthly series: last 12 months when "all", else Jan–Dec of the year.
        $months = $year === 'all'
            ? collect(range(11, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i))
            : collect(range(1, 12))->map(fn ($m) => now()->setDate((int) $year, $m, 1)->startOfDay());
        $monthly = $months->map(fn ($m) => [
            'label' => $m->format('M'),
            'sub' => $m->format('Y'),
            'fuel' => $lines->filter(fn ($l) => $l['category'] === 'Fuel' && $l['date']->format('Ym') === $m->format('Ym'))->sum('amount'),
            'other' => $lines->filter(fn ($l) => $l['category'] !== 'Fuel' && $l['date']->format('Ym') === $m->format('Ym'))->sum('amount'),
        ]);

        $byYear = $lines->groupBy(fn ($l) => $l['date']->year)->map(fn ($g) => $g->sum('amount'))->sortKeysDesc();

        // Running cost per km (distance from odometer history in the period).
        $distance = 0;
        foreach ($vehicles->whereIn('id', $ids) as $v) {
            $q = $v->odometerReadings();
            if ($year !== 'all') {
                $q->whereYear('recorded_on', (int) $year);
            }
            $distance += max(0, (int) $q->max('reading') - (int) $q->min('reading'));
        }

        return view('expenses.index', compact(
            'vehicles', 'filter', 'year', 'years', 'total', 'byVehicle', 'byCategory', 'monthly', 'byYear', 'distance'
        ));
    }
}
