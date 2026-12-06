<a href="{{ $a['url'] }}" class="job {{ $a['state'] }}">
  <span class="job-icon"><x-icon :name="$a['kind'] === 'document' ? 'file' : ($a['state'] === 'overdue' ? 'alert' : 'clock')"/></span>
  <div class="job-main">
    <div class="job-title">{{ $a['title'] }}</div>
    <div class="job-kind">{{ $a['vehicle']->display_name }}{{ $a['vehicle']->plate_number ? ' · '.$a['vehicle']->plate_number : '' }}</div>
  </div>
  <div class="detail">{{ $a['detail'] }}</div>
</a>
