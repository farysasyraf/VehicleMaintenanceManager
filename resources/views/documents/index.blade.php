@extends('layouts.app')
@section('title', 'Documents')
@section('heading', 'Documents & renewals')

@section('content')
<div class="tabs">
  <a href="{{ route('documents.index') }}" class="{{ $filter ? '' : 'active' }}">All vehicles</a>
  @foreach ($vehicles as $v)
    <a href="{{ route('documents.index', ['vehicle' => $v->id]) }}" class="{{ $filter?->id === $v->id ? 'active' : '' }}">{{ $v->display_name }}</a>
  @endforeach
</div>

<div class="grid grid-main">
  <section class="panel flush">
    <div class="panel-head"><div class="panel-title">Your documents <span class="count">{{ $documents->count() }}</span></div></div>
    @if ($documents->isEmpty())
      <div style="padding:0 24px 24px"><div class="empty"><x-icon name="file" class="empty-art" style="height:44px"/><span class="stencil">No documents yet</span>Add your road tax, insurance, licence or warranty and we'll remind you before they expire.</div></div>
    @else
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>Document</th><th>Vehicle</th><th>Expires</th><th>Status</th><th class="num">Cost</th><th></th></tr></thead>
        <tbody>
          @foreach ($documents as $d)
            @php $days = $d->daysLeft(); @endphp
            <tr>
              <td>
                <div style="font-weight:600">{{ $d->display_title }}</div>
                <div class="small muted">{{ collect([$d->title ? $d->type_label : null, $d->provider, $d->reference_number])->filter()->implode(' · ') }}</div>
                @if ($d->attachments->isNotEmpty())
                  <div class="small">@foreach ($d->attachments as $att)<a href="{{ $att->url }}" target="_blank"><x-icon name="clip" style="width:12px;height:12px;vertical-align:-1px"/> {{ \Illuminate\Support\Str::limit($att->original_name, 24) }}</a> @endforeach</div>
                @endif
              </td>
              <td class="small">{{ $d->vehicle->display_name }}</td>
              <td class="nowrap">
                {{ $d->expires_on?->format('d M Y') ?? '—' }}
                @if ($days !== null)<div class="small {{ $days < 0 ? '' : 'dim' }}" @if($days < 0) style="color:#ff8a80" @endif>{{ $days < 0 ? \App\Support\ScheduleStatus::humanDays(abs($days)).' ago' : 'in '.\App\Support\ScheduleStatus::humanDays($days) }}</div>@endif
              </td>
              <td><x-status :state="$d->status()" :label="$d->statusLabel()"/></td>
              <td class="num">{{ $d->cost !== null ? money($d->cost) : '—' }}</td>
              <td class="nowrap right">
                @if (in_array($d->status(), ['overdue', 'due_soon']))
                  <button class="btn btn-sm btn-primary" data-open="renew-{{ $d->id }}"><x-icon name="refresh"/>Renew</button>
                @endif
                <a href="{{ route('documents.index', array_filter(['vehicle' => $filter?->id, 'edit' => $d->id])) }}#form" class="btn btn-sm btn-ghost"><x-icon name="edit"/></a>
              </td>
            </tr>
            @push('dialogs')
            <dialog id="renew-{{ $d->id }}">
              <div class="dlg-head"><div class="panel-title">Renew {{ $d->display_title }}</div><button class="x" data-close aria-label="Close">&times;</button></div>
              <form method="POST" action="{{ route('documents.renew', $d) }}" class="dlg-body">
                @csrf
                <p class="small muted">Creates a new record from today; the old one is kept as history.</p>
                <div class="form-grid">
                  <x-field name="expires_on" label="New expiry" type="date" :value="($d->expires_on && $d->expires_on->isFuture() ? $d->expires_on : now())->copy()->addYear()->toDateString()" required :id="'re'.$d->id"/>
                  <x-field name="cost" label="Cost" type="number" step="0.01" min="0" :value="$d->cost" :pre="config('garage.currency')" :id="'rc'.$d->id"/>
                </div>
                <div class="form-actions"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-primary">Renew</button></div>
              </form>
            </dialog>
            @endpush
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </section>

  <section class="panel" id="form">
    @php $d = $editing; @endphp
    <div class="panel-head"><div class="panel-title">{{ $d ? 'Edit document' : 'Add document' }}</div></div>
    <form method="POST" action="{{ $d ? route('documents.update', $d) : route('documents.store') }}" enctype="multipart/form-data">
      @csrf @if ($d) @method('PUT') @endif
      <div class="form-grid">
        <div class="field">
          <label for="doc-vehicle">Vehicle</label>
          <select id="doc-vehicle" name="vehicle_id" required>
            @foreach ($vehicles as $v)<option value="{{ $v->id }}" @selected(old('vehicle_id', $d?->vehicle_id ?? $filter?->id) == $v->id)>{{ $v->display_name }}</option>@endforeach
          </select>
        </div>
        <div class="field">
          <label for="doc-type">Type</label>
          <select id="doc-type" name="type" required>
            @foreach (\App\Models\VehicleDocument::TYPES as $k => $label)<option value="{{ $k }}" @selected(old('type', $d?->type) === $k)>{{ $label }}</option>@endforeach
          </select>
        </div>
        <x-field name="title" label="Title (optional)" :value="$d?->title" class="span-2" placeholder="e.g. Comprehensive cover"/>
        <x-field name="provider" label="Provider" :value="$d?->provider" placeholder="Insurer, JPJ…"/>
        <x-field name="reference_number" label="Policy / ref no." :value="$d?->reference_number"/>
        <x-field name="issued_on" label="Issued / start" type="date" :value="$d?->issued_on?->toDateString()"/>
        <x-field name="expires_on" label="Expires" type="date" :value="$d?->expires_on?->toDateString()"/>
        <x-field name="cost" label="Cost" type="number" step="0.01" min="0" :value="$d?->cost" :pre="config('garage.currency')"/>
        <x-field name="remind_days_before" label="Remind me" type="number" min="0" :value="$d?->remind_days_before ?? 30" addon="days before"/>
        <x-field name="notes" label="Notes" type="textarea" :value="$d?->notes" class="span-2"/>
        <div class="span-2">
          <label class="filedrop"><x-icon name="clip" style="width:20px;height:20px"/><span data-files="Attach a copy (image or PDF)">Attach a copy (image or PDF)</span><input type="file" name="files[]" multiple accept="image/*,application/pdf"></label>
        </div>
      </div>
      <div class="form-actions">
        @if ($d)
          <button type="submit" form="doc-del" class="btn btn-danger btn-sm" style="margin-right:auto">Delete</button>
          <a href="{{ route('documents.index', array_filter(['vehicle' => $filter?->id])) }}" class="btn btn-ghost">Cancel</a>
        @endif
        <button class="btn btn-primary">{{ $d ? 'Save' : 'File document' }}</button>
      </div>
    </form>
    @if ($d)
      <form id="doc-del" method="POST" action="{{ route('documents.destroy', $d) }}" data-confirm="Delete this document?">@csrf @method('DELETE')</form>
      @foreach ($d->attachments as $att)
        <div class="row between small mt-1"><a href="{{ $att->url }}" target="_blank">{{ $att->original_name }}</a>
          <form method="POST" action="{{ route('attachments.destroy', $att) }}" data-confirm="Remove attachment?">@csrf @method('DELETE')<button class="linkbtn danger small">Remove</button></form></div>
      @endforeach
    @endif
  </section>
</div>
@endsection
