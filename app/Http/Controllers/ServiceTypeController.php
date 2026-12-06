<?php

namespace App\Http\Controllers;

use App\Models\ServiceType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceTypeController extends Controller
{
    public function index()
    {
        $types = ServiceType::availableTo(auth()->user())->get()->groupBy(fn ($t) => $t->isPreset() ? 'preset' : 'custom');

        return view('service-types.index', [
            'presets' => $types->get('preset', collect()),
            'custom' => $types->get('custom', collect()),
        ]);
    }

    public function store(Request $request)
    {
        $request->user()->serviceTypes()->create($this->validated($request));

        return back()->with('ok', 'Service type added.');
    }

    public function update(Request $request, ServiceType $serviceType)
    {
        abort_unless($serviceType->user_id === auth()->id(), 404);
        $serviceType->update($this->validated($request));

        return back()->with('ok', 'Service type updated.');
    }

    public function destroy(ServiceType $serviceType)
    {
        abort_unless($serviceType->user_id === auth()->id(), 404);
        $serviceType->delete();

        return back()->with('ok', 'Service type deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'category' => ['required', Rule::in(array_keys(ServiceType::CATEGORIES))],
            'applies_to' => ['nullable', Rule::in(array_keys(ServiceType::APPLIES_TO))],
            'default_interval_km' => ['nullable', 'integer', 'min:100', 'max:1000000'],
            'default_interval_months' => ['nullable', 'integer', 'min:1', 'max:240'],
        ]);
    }
}
