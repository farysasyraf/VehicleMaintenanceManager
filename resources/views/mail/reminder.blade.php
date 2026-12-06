<div style="font-family:Arial,Helvetica,sans-serif;background:#f4f6f8;padding:24px;color:#18212b">
  <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e7ed">
    <div style="background:#0f766e;padding:18px 24px;color:#ffffff;font-size:18px;font-weight:bold">{{ config('app.name') }}</div>
    <div style="padding:22px 24px">
      <p style="margin:0 0 6px;font-size:16px">Hi {{ explode(' ', trim($user->name))[0] }},</p>
      <p style="margin:0 0 18px;color:#566170">Here's what's coming up for your vehicles:</p>
      @foreach ($alerts as $a)
        <div style="padding:12px 14px;margin-bottom:8px;border-radius:10px;background:{{ $a['state'] === 'overdue' ? '#fdebea' : '#fdf1df' }}">
          <strong>{{ $a['title'] }}</strong> · {{ $a['vehicle']->display_name }}<br>
          <span style="color:{{ $a['state'] === 'overdue' ? '#c2362b' : '#b45309' }};font-size:14px">{{ $a['detail'] }}</span>
        </div>
      @endforeach
      <p style="margin:20px 0 0"><a href="{{ route('dashboard') }}" style="display:inline-block;background:#0f766e;color:#ffffff;padding:10px 18px;border-radius:10px;text-decoration:none;font-weight:bold">Open {{ config('app.name') }}</a></p>
    </div>
  </div>
</div>
