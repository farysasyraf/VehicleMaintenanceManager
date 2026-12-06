<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Service history · {{ $vehicle->full_name }} {{ $vehicle->plate_number }}</title>
  <style>@font-face { font-family: "Plus Jakarta Sans"; font-style: normal; font-weight: 200 800; font-display: swap; src: url("{{ asset('fonts/plus-jakarta-sans-latin.woff2') }}") format("woff2"); }</style>
  <style>
    * { box-sizing: border-box; }
    body { font-family: "Plus Jakarta Sans", Arial, sans-serif; color: #18212b; margin: 0; background: #f4f6f8; font-size: 13px; }
    .sheet { max-width: 860px; margin: 24px auto; background: #fff; padding: 36px 44px; border-radius: 14px; overflow: hidden; box-shadow: 0 4px 20px rgba(16,24,40,.08); }
    .hz { height: 6px; background: #0f766e; margin: -36px -44px 28px; }
    h1 { font-size: 24px; font-weight: 800; margin: 0; letter-spacing: -.01em; }
    h2 { font-size: 15px; font-weight: 700; margin: 28px 0 8px; color: #0f766e; }
    .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; }
    .plate { display: inline-block; background: #14181d; color: #fff; padding: 3px 12px; font-weight: 700; letter-spacing: .08em; font-size: 16px; border-radius: 6px; }
    .spec { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px 16px; margin-top: 18px; }
    .spec .k { font-size: 11px; color: #566170; font-weight: 600; }
    .spec .v { font-weight: 600; }
    table { width: 100%; border-collapse: collapse; }
    th { text-align: left; font-size: 11px; color: #566170; border-bottom: 1px solid #cfd7e0; padding: 8px 6px; background: #f1f4f7; }
    td { padding: 8px 6px; border-bottom: 1px solid #e2e7ed; vertical-align: top; }
    .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    tfoot td { font-weight: 700; border-top: 2px solid #cfd7e0; border-bottom: 0; }
    .muted { color: #566170; }
    .toolbar { max-width: 860px; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; }
    .toolbar button, .toolbar a { font: 700 14px "Plus Jakarta Sans", Arial; padding: 10px 16px; border: 1px solid #0f766e; background: #0f766e; color: #fff; cursor: pointer; text-decoration: none; border-radius: 10px; }
    .toolbar a { background: #fff; color: #18212b; border-color: #cfd7e0; }
    .foot { margin-top: 26px; font-size: 11px; color: #888; display: flex; justify-content: space-between; }
    @media print { body { background: #fff; } .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; } .hz { margin: 0 0 20px; } .toolbar { display: none; } }
  </style>
</head>
<body>
<div class="toolbar">
  <a href="{{ route('vehicles.show', $vehicle) }}">← Back</a>
  <button onclick="window.print()">Print / Save as PDF</button>
</div>
<div class="sheet">
  <div class="hz"></div>
  <div class="head">
    <div>
      <h1>Service history</h1>
      <div style="font-size:18px;font-weight:700;margin-top:6px">{{ $vehicle->full_name }}</div>
    </div>
    @if ($vehicle->plate_number)<span class="plate">{{ $vehicle->plate_number }}</span>@endif
  </div>
  <div class="spec">
    <div><div class="k">VIN / chassis</div><div class="v">{{ $vehicle->vin ?: '—' }}</div></div>
    <div><div class="k">Colour</div><div class="v">{{ $vehicle->colour ?: '—' }}</div></div>
    <div><div class="k">Odometer</div><div class="v">{{ km($vehicle->odometer) }}</div></div>
    <div><div class="k">Records</div><div class="v">{{ $records->count() }} services</div></div>
  </div>

  <h2>Service records</h2>
  <table>
    <thead><tr><th>Date</th><th class="num">Odometer</th><th>Work done</th><th>Workshop</th><th class="num">Cost</th></tr></thead>
    <tbody>
      @forelse ($records as $r)
        <tr>
          <td class="nowrap">{{ $r->performed_on->format('d M Y') }}</td>
          <td class="num">{{ $r->odometer ? number_format($r->odometer) : '—' }}</td>
          <td><strong>{{ $r->title }}</strong>
            @if ($r->serviceTypes->isNotEmpty())<div class="muted">{{ $r->serviceTypes->pluck('name')->implode(', ') }}</div>@endif
            @if ($r->parts)<div class="muted">Parts: {{ $r->parts }}</div>@endif</td>
          <td>{{ $r->workshop }}</td>
          <td class="num">{{ money($r->cost) }}</td>
        </tr>
      @empty
        <tr><td colspan="5" class="muted">No service records.</td></tr>
      @endforelse
    </tbody>
    <tfoot><tr><td colspan="4">Total maintenance spend</td><td class="num">{{ money($records->sum('cost')) }}</td></tr></tfoot>
  </table>

  @if ($vehicle->schedules->isNotEmpty())
  <h2>Maintenance status</h2>
  <table>
    <thead><tr><th>Item</th><th>Interval</th><th>Last done</th><th>Status</th></tr></thead>
    <tbody>
      @foreach ($vehicle->schedules->where('active', true) as $s)
        @php $st = $s->status(); @endphp
        <tr>
          <td>{{ $s->serviceType->name }}</td>
          <td>{{ $s->intervalLabel() }}</td>
          <td>{{ $s->last_done_on?->format('d M Y') ?? '—' }}{{ $s->last_done_km !== null ? ' @ '.km($s->last_done_km) : '' }}</td>
          <td>{{ $st->label() }} <span class="muted">{{ $st->summary() }}</span></td>
        </tr>
      @endforeach
    </tbody>
  </table>
  @endif

  <div class="foot"><span>Generated {{ now()->format('d M Y') }} · {{ config('app.name') }}</span><span>{{ $vehicle->plate_number }}</span></div>
</div>
</body>
</html>
