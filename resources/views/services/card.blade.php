<article class="jobcard">
  <div class="jobcard-head">
    <span class="jobcard-date">{{ $r->performed_on->format('d M Y') }}</span>
    <span class="jobcard-title">{{ $r->title }}</span>
    <span class="jobcard-cost">{{ money($r->cost) }}</span>
  </div>
  <div class="jobcard-meta">
    @if ($showVehicle ?? false)<span><b>{{ $r->vehicle->display_name }}</b>{{ $r->vehicle->plate_number ? ' · '.$r->vehicle->plate_number : '' }}</span>@endif
    @if ($r->odometer)<span><b class="mono">{{ number_format($r->odometer) }}</b> km</span>@endif
    @if ($r->workshop)<span>At <b>{{ $r->workshop }}</b></span>@endif
    @if ($r->parts)<span>Parts <b>{{ $r->parts }}</b></span>@endif
  </div>
  @if ($r->serviceTypes->isNotEmpty())
    <div class="jobcard-items">@foreach ($r->serviceTypes as $t)<span>{{ $t->name }}</span>@endforeach</div>
  @endif
  @if ($r->notes)<div class="jobcard-notes" style="white-space:pre-line">{{ $r->notes }}</div>@endif
  <div class="jobcard-foot">
    @if ($r->attachments->isNotEmpty())
      <div class="thumbs">
        @foreach ($r->attachments as $att)
          <a href="{{ $att->url }}" target="_blank" title="{{ $att->original_name }}">
            @if ($att->isImage())<img src="{{ $att->url }}" alt="{{ $att->original_name }}" loading="lazy">@else<span class="file">{{ pathinfo($att->original_name, PATHINFO_EXTENSION) }}</span>@endif
          </a>
        @endforeach
      </div>
    @endif
    <span class="spacer"></span>
    <a href="{{ route('services.edit', $r) }}">Edit</a>
  </div>
</article>
