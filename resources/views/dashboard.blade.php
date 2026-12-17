<x-layout title="Beranda">
  @if (! $company)
    <p class="nc-note">{{ auth()->user()->isSuperAdmin() ? 'Pilih perusahaan untuk melihat absensi dan karyawannya.' : 'Akun ini tidak terhubung ke perusahaan.' }}</p>
    @can('superadmin')<p><a class="btn main" href="{{ route('companies.index') }}">Pilih perusahaan</a></p>@endcan
  @else
    <p>{{ now()->setTimezone($company->timezone)->locale('id')->translatedFormat('l, j F Y') }}</p>
    <dl class="ad-stats">
      <div><dt>Sudah absen</dt><dd>{{ $today['present'] }}</dd></div>
      <div><dt>Telat</dt><dd>{{ $today['late'] }}</dd></div>
      <div><dt>Belum absen</dt><dd>{{ $today['waiting'] }}</dd></div>
      <div><dt>Karyawan aktif</dt><dd>{{ $today['employees'] }}</dd></div>
    </dl>
    @if ($today['no_shift'])
      <p class="nc-note bad">{{ $today['no_shift'] }} karyawan belum punya shift, jadi scan-nya akan ditolak. <a href="{{ route('employees.index') }}">Atur shift</a></p>
    @endif
    <h2>Alat absensi</h2>
    @forelse ($devices as $d)
      <p class="ad-line"><strong>{{ $d->name }}</strong> <span>{{ $d->location }}</span> <x-online :device="$d" /></p>
    @empty
      <p>Belum ada alat aktif. <a href="{{ route('devices.index') }}">Tambah alat</a></p>
    @endforelse
  @endif
</x-layout>
