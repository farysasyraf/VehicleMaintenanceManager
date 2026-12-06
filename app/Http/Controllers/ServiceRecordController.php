<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\MaintenanceSchedule;
use App\Models\ServiceRecord;
use App\Models\ServiceType;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ServiceRecordController extends Controller
{
    /** Full service history across vehicles, with search & filters. */
    public function index(Request $request)
    {
        $records = $this->filteredQuery($request)->paginate(25)->withQueryString();
        $vehicles = auth()->user()->vehicles()->orderBy('created_at')->get();
        $types = ServiceType::availableTo(auth()->user())->get();
        $total = $this->filteredQuery($request)->sum('cost');

        return view('services.index', compact('records', 'vehicles', 'types', 'total'));
    }

    public function create(Request $request)
    {
        $vehicles = auth()->user()->vehicles()->active()->orderBy('created_at')->get();
        if ($vehicles->isEmpty()) {
            return redirect()->route('vehicles.create');
        }

        $preselect = $vehicles->firstWhere('id', (int) $request->query('vehicle')) ?? $vehicles->first();
        $record = (new ServiceRecord)->forceFill([
            'vehicle_id' => $preselect->id,
            'performed_on' => now(),
        ]);
        $selectedTypes = array_filter([(int) $request->query('type')]);

        return view('services.form', [
            'record' => $record,
            'vehicles' => $vehicles,
            'types' => ServiceType::availableTo(auth()->user())->get(),
            'selectedTypes' => $selectedTypes,
        ]);
    }

    public function store(Request $request)
    {
        $vehicle = $this->vehicleFromRequest($request);
        [$data, $typeIds] = $this->validated($request);

        $record = $vehicle->serviceRecords()->create($data);
        $record->serviceTypes()->sync($typeIds);
        $this->storeAttachments($request, $record);

        $vehicle->recordOdometer($record->odometer, $record->performed_on, 'service');

        $updated = $this->applyToSchedules($vehicle, $record, $request->boolean('create_schedules'));

        return redirect()->route('vehicles.show', $vehicle)->with('ok',
            'Service saved.'.($updated ? " {$updated} reminder(s) updated." : ''));
    }

    public function show(ServiceRecord $service)
    {
        $this->own($service->vehicle);

        return redirect()->route('services.edit', $service);
    }

    public function edit(ServiceRecord $service)
    {
        $this->own($service->vehicle);
        $service->load(['serviceTypes', 'attachments']);

        return view('services.form', [
            'record' => $service,
            'vehicles' => auth()->user()->vehicles()->orderBy('created_at')->get(),
            'types' => ServiceType::availableTo(auth()->user())->get(),
            'selectedTypes' => $service->serviceTypes->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, ServiceRecord $service)
    {
        $oldVehicle = $this->own($service->vehicle);
        $vehicle = $this->vehicleFromRequest($request);
        [$data, $typeIds] = $this->validated($request);

        $oldTypeIds = $service->serviceTypes()->pluck('service_types.id')->all();

        $data['vehicle_id'] = $vehicle->id;
        $service->forceFill($data)->save();
        $service->serviceTypes()->sync($typeIds);
        $this->storeAttachments($request, $service);

        $vehicle->recordOdometer($service->odometer, $service->performed_on, 'service');

        // Types removed from this record: re-derive from remaining history.
        $removed = array_diff($oldTypeIds, $typeIds);
        if ($removed || $oldVehicle->id !== $vehicle->id) {
            MaintenanceSchedule::where('vehicle_id', $oldVehicle->id)
                ->whereIn('service_type_id', $oldVehicle->id !== $vehicle->id ? $oldTypeIds : $removed)
                ->get()->each->recalculateFromHistory();
        }

        // Re-derive the rest from history so an edited date/km is reflected.
        MaintenanceSchedule::where('vehicle_id', $vehicle->id)->whereIn('service_type_id', $typeIds)
            ->get()->each->recalculateFromHistory();
        $this->applyToSchedules($vehicle, $service->fresh('serviceTypes'), $request->boolean('create_schedules'));

        return redirect()->route('vehicles.show', $vehicle)->with('ok', 'Service updated.');
    }

    public function destroy(ServiceRecord $service)
    {
        $vehicle = $this->own($service->vehicle);
        $typeIds = $service->serviceTypes()->pluck('service_types.id')->all();

        $service->attachments->each->delete();
        $service->delete();

        MaintenanceSchedule::where('vehicle_id', $vehicle->id)->whereIn('service_type_id', $typeIds)
            ->get()->each->recalculateFromHistory();

        return redirect()->route('vehicles.show', $vehicle)->with('ok', 'Service deleted.');
    }

    /** CSV export of (filtered) service history. */
    public function export(Request $request)
    {
        $records = $this->filteredQuery($request)->get();
        $filename = 'service-history-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, ['Date', 'Vehicle', 'Plate', 'Mileage (km)', 'Service', 'Items', 'Workshop', 'Parts', 'Cost', 'Notes']);
            foreach ($records as $r) {
                fputcsv($out, [
                    $r->performed_on->toDateString(), $r->vehicle->full_name, $r->vehicle->plate_number,
                    $r->odometer, $r->title, $r->serviceTypes->pluck('name')->implode('; '),
                    $r->workshop, $r->parts, number_format((float) $r->cost, 2, '.', ''), $r->notes,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Printable service-history report for one vehicle (Print → Save as PDF). */
    public function report(Vehicle $vehicle)
    {
        $this->own($vehicle)->load(['serviceRecords.serviceTypes', 'schedules.serviceType', 'documents']);
        $records = $vehicle->serviceRecords->sortByDesc('performed_on');

        return view('services.report', compact('vehicle', 'records'));
    }

    private function filteredQuery(Request $request)
    {
        $vehicleIds = auth()->user()->vehicles()->pluck('id');

        return ServiceRecord::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->with(['vehicle', 'serviceTypes', 'attachments'])
            ->when($request->query('vehicle'), fn ($q, $v) => $q->where('vehicle_id', $v))
            ->when($request->query('type'), fn ($q, $t) => $q->whereHas('serviceTypes', fn ($qq) => $qq->where('service_types.id', $t)))
            ->when($request->query('from'), fn ($q, $d) => $q->where('performed_on', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->where('performed_on', '<=', $d))
            ->when($request->query('q'), function ($q, $term) {
                $q->where(fn ($qq) => $qq->where('title', 'like', "%{$term}%")
                    ->orWhere('workshop', 'like', "%{$term}%")
                    ->orWhere('parts', 'like', "%{$term}%")
                    ->orWhere('notes', 'like', "%{$term}%"));
            })
            ->orderByDesc('performed_on')->orderByDesc('id');
    }

    /** @return array{0: array, 1: array<int>} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'integer'],
            'performed_on' => ['required', 'date'],
            'odometer' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'title' => ['nullable', 'string', 'max:120'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'workshop' => ['nullable', 'string', 'max:120'],
            'parts' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'types' => ['required', 'array', 'min:1'],
            'types.*' => ['integer'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,heic,pdf'],
        ], ['types.required' => 'Choose at least one thing that was done (e.g. engine oil).']);

        $typeIds = ServiceType::availableTo($request->user())->whereIn('id', $data['types'])->pluck('id')->all();

        if (empty($data['title'])) {
            $data['title'] = ServiceType::whereIn('id', $typeIds)->pluck('name')->take(3)->implode(' + ');
        }
        $data['cost'] = $data['cost'] ?? 0;

        unset($data['types'], $data['files'], $data['vehicle_id']);

        return [$data, $typeIds];
    }

    private function storeAttachments(Request $request, ServiceRecord $record): void
    {
        foreach ((array) $request->file('files', []) as $file) {
            Attachment::storeFor($record, $file, 'receipts');
        }
    }

    /**
     * Reset matching schedule items; optionally create schedules for types
     * that have default intervals but aren't scheduled yet.
     */
    private function applyToSchedules(Vehicle $vehicle, ServiceRecord $record, bool $createMissing): int
    {
        $count = 0;
        /** @var Collection $types */
        $types = $record->serviceTypes()->get();

        foreach ($types as $type) {
            $schedule = $vehicle->schedules()->where('service_type_id', $type->id)->first();

            if (! $schedule && $createMissing && $type->appliesTo($vehicle->type) && $type->hasIntervalFor($vehicle->type)) {
                $schedule = $vehicle->addSchedule($type);
            }

            if ($schedule) {
                $schedule->setRelation('vehicle', $vehicle);
                $schedule->applyService($record);
                $count++;
            }
        }

        return $count;
    }
}
