<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\VehicleDocument;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $vehicles = auth()->user()->vehicles()->orderBy('created_at')->get();
        if ($vehicles->isEmpty()) {
            return redirect()->route('vehicles.create');
        }

        $filter = $this->vehicleFromRequest($request);
        $documents = VehicleDocument::whereIn('vehicle_id', $filter ? [$filter->id] : $vehicles->pluck('id'))
            ->with(['vehicle', 'attachments'])
            ->orderByRaw('expires_on is null')->orderBy('expires_on')->get();

        $editing = $request->query('edit') ? $documents->firstWhere('id', (int) $request->query('edit')) : null;

        return view('documents.index', compact('vehicles', 'documents', 'filter', 'editing'));
    }

    public function store(Request $request)
    {
        $vehicle = $this->vehicleFromRequest($request);
        $doc = $vehicle->documents()->create($this->validated($request));
        $this->storeAttachments($request, $doc);

        return redirect()->route('documents.index', ['vehicle' => $vehicle->id])->with('ok', "{$doc->display_title} saved.");
    }

    public function update(Request $request, VehicleDocument $document)
    {
        $this->own($document->vehicle);
        $vehicle = $this->vehicleFromRequest($request);
        $data = $this->validated($request);
        $data['vehicle_id'] = $vehicle->id;
        $document->forceFill($data)->save();
        $this->storeAttachments($request, $document);

        return redirect()->route('documents.index', ['vehicle' => $vehicle->id])->with('ok', "{$document->display_title} updated.");
    }

    /** Renew: copy the document forward one year (or a given expiry). */
    public function renew(Request $request, VehicleDocument $document)
    {
        $this->own($document->vehicle);
        $data = $request->validate([
            'expires_on' => ['required', 'date'],
            'cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $new = $document->replicate(['created_at', 'updated_at']);
        $new->issued_on = now();
        $new->expires_on = $data['expires_on'];
        $new->cost = $data['cost'] ?? null;
        $new->save();

        return redirect()->route('documents.index', ['vehicle' => $document->vehicle_id])
            ->with('ok', "{$document->display_title} renewed until ".$new->expires_on->format('d M Y').'.');
    }

    public function destroy(VehicleDocument $document)
    {
        $this->own($document->vehicle);
        $document->attachments->each->delete();
        $document->delete();

        return back()->with('ok', 'Document removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'integer'],
            'type' => ['required', Rule::in(array_keys(VehicleDocument::TYPES))],
            'title' => ['nullable', 'string', 'max:80'],
            'provider' => ['nullable', 'string', 'max:80'],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'issued_on' => ['nullable', 'date'],
            'expires_on' => ['nullable', 'date'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'remind_days_before' => ['nullable', 'integer', 'min:0', 'max:365'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,heic,pdf'],
        ]);
        $data['remind_days_before'] = $data['remind_days_before'] ?? 30;
        unset($data['vehicle_id'], $data['files']);

        return $data;
    }

    private function storeAttachments(Request $request, VehicleDocument $doc): void
    {
        foreach ((array) $request->file('files', []) as $file) {
            Attachment::storeFor($doc, $file, 'documents');
        }
    }
}
