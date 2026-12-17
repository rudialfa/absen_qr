@php
  $navCompany = \App\Support\CurrentCompany::find(request());
  $super = auth()->user()->isSuperAdmin();
  $link = fn (string $route, string $label, string $match) => [route($route), $label, request()->routeIs($match)];
  $links = [$link('dashboard', 'Beranda', 'dashboard')];
  if ($navCompany) {
      array_push($links, $link('employees.index', 'Karyawan', 'employees.*'), $link('shifts.index', 'Shift', 'shifts.*'),
          $link('attendance.index', 'Absensi', 'attendance.index'), $link('attendance.scans', 'Riwayat scan', 'attendance.scans'),
          $link('devices.index', 'Alat', 'devices.*'), [route('namecard.index'), 'Name card', request()->routeIs('namecard.*') && ! request()->routeIs('namecard.admin.*')],
          $link('profile', 'Profil', 'profile'));
  }
@endphp
<header class="ad-nav">
  <div class="ad-who">
    <strong>{{ $navCompany?->name ?? 'Superadmin' }}</strong>
    <span class="nc-row">
      @if ($super)<a href="{{ route('companies.index') }}">Ganti perusahaan</a>@endif
      <a href="{{ route('account') }}">{{ auth()->user()->name }}</a>
      <form method="post" action="{{ route('logout') }}">@csrf <button class="ad-link">Keluar</button></form>
    </span>
  </div>
  <nav aria-label="Menu utama">
    @foreach ($links as [$url, $label, $on])<a href="{{ $url }}" @if ($on) aria-current="page" @endif>{{ $label }}</a>@endforeach
  </nav>
  @if ($super)
    <nav aria-label="Menu superadmin" class="ad-super">
      @foreach ([['companies.index', 'Perusahaan', 'companies.*'], ['hr.index', 'Akun HR', 'hr.*'], ['namecard.admin.index', 'Kelola template', 'namecard.admin.*']] as [$r, $label, $m])
        <a href="{{ route($r) }}" @if (request()->routeIs($m)) aria-current="page" @endif>{{ $label }}</a>
      @endforeach
    </nav>
  @endif
</header>
