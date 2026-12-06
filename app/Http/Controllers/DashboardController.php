<?php

namespace App\Http\Controllers;

use App\Models\FuelLog;
use App\Models\ServiceRecord;
use App\Support\Alerts;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();

        $vehicles = $user->vehicles()->active()
            ->with(['schedules.serviceType', 'documents', 'serviceRecords.serviceTypes'])
            ->orderBy('created_at')->get();

        if ($vehicles->isEmpty()) {
            return redirect()->route('vehicles.create');
        }

        $alerts = Alerts::for($user);

        $vehicleIds = $vehicles->pluck('id');
        $yearStart = now()->startOfYear();
        $spendYear = ServiceRecord::whereIn('vehicle_id', $vehicleIds)->where('performed_on', '>=', $yearStart)->sum('cost')
            + FuelLog::whereIn('vehicle_id', $vehicleIds)->where('filled_on', '>=', $yearStart)->sum('total_cost');

        $recent = ServiceRecord::whereIn('vehicle_id', $vehicleIds)->with(['vehicle', 'serviceTypes'])
            ->orderByDesc('performed_on')->orderByDesc('id')->limit(5)->get();

        return view('dashboard', compact('vehicles', 'alerts', 'spendYear', 'recent'));
    }
}
