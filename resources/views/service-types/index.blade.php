@extends('layouts.app')
@section('title', 'Service types')
@section('heading', 'Service types')

@section('content')
<div class="grid grid-main">
  <div class="stack">
    <section class="panel flush">
      <div class="panel-head"><div class="panel-title">Your custom types <span class="count">{{ $custom->count() }}</span></div></div>
      @if ($custom->isEmpty())
        <div style="padding:0 24px 24px"><p class="muted mb-0">None yet. Add things like "Dashcam install", "Detailing" or "Gearbox oil".</p></div>
      @else
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th>Name</th><th>For</th><th>Category</th><th>Default interval</th><th></th></tr></thead>
          <tbody>
          @foreach ($custom as $t)
            <tr>
              <td style="font-weight:600">{{ $t->name }}</td>
              <td class="small">{{ $t->appliesToLabel() }}</td>
              <td class="muted">{{ \App\Models\ServiceType::CATEGORIES[$t->category] ?? $t->category }}</td>
              <td class="mono small">{{ $t->defaultIntervalLabel() }}</td>
              <td class="right nowrap">
                <button class="btn btn-sm btn-ghost" data-open="type-{{ $t->id }}"><x-icon name="edit"/></button>
                <form method="POST" action="{{ route('service-types.destroy', $t) }}" class="inline" data-confirm="Delete {{ $t->name }}? It will be removed from reminders and service records.">@csrf @method('DELETE')<button class="btn btn-sm btn-ghost"><x-icon name="trash"/></button></form>
              </td>
            </tr>
            @push('dialogs')
              <dialog id="type-{{ $t->id }}">
                <div class="dlg-head"><div class="panel-title">Edit {{ $t->name }}</div><button class="x" data-close aria-label="Close">&times;</button></div>
                <form method="POST" action="{{ route('service-types.update', $t) }}" class="dlg-body">@csrf @method('PUT')
                  @include('service-types.fields', ['t' => $t, 'p' => 'e'.$t->id])
                  <div class="form-actions"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-primary">Save</button></div>
                </form>
              </dialog>
            @endpush
          @endforeach
          </tbody>
        </table>
      </div>
      @endif
    </section>

    <section class="panel flush">
      <div class="panel-head"><div class="panel-title">Built-in types <span class="count">{{ $presets->count() }}</span></div></div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th>Name</th><th>For</th><th>Category</th><th class="num">Car</th><th class="num">Motorcycle / scooter</th></tr></thead>
          <tbody>
          @foreach ($presets as $t)
            <tr><td>{{ $t->name }}</td><td class="small">{{ $t->appliesToLabel() }}</td><td class="muted small">{{ \App\Models\ServiceType::CATEGORIES[$t->category] ?? $t->category }}</td>
              <td class="num">{{ $t->appliesTo('car') ? $t->defaultIntervalLabel('car') : '' }}</td>
              <td class="num">{{ $t->appliesTo('motorcycle') || $t->appliesTo('scooter') ? $t->defaultIntervalLabel($t->appliesTo('motorcycle') ? 'motorcycle' : 'scooter') : '' }}</td></tr>
          @endforeach
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <section class="panel">
    <div class="panel-head"><div class="panel-title">Add your own type</div></div>
    <form method="POST" action="{{ route('service-types.store') }}">
      @csrf
      @include('service-types.fields', ['t' => null, 'p' => 'n'])
      <div class="form-actions"><button class="btn btn-primary"><x-icon name="plus"/>Add type</button></div>
    </form>
  </section>
</div>
@endsection
