@php($local = fn ($t) => $t?->setTimezone($company->timezone))
<x-layout title="Absensi">
  <x-slot:actions><a class="btn main" href="{{ route('attendance.export', request()->only(['dari', 'sampai', 'karyawan', 'status'])) }}">Unduh untuk Excel</a></x-slot:actions>
  <form class="nc-new" method="get">
    <label class="f"><span>Dari</span><input type="date" name="dari" value="{{ $range->from->toDateString() }}"></label>
    <label class="f"><span>Sampai</span><input type="date" name="sampai" value="{{ $range->to->toDateString() }}"></label>
    <label class="f"><span>Karyawan</span><select name="karyawan"><option value="">Semua</option>
      @foreach ($employees as $e)<option value="{{ $e->id }}" @selected($employeeId === $e->id)>{{ $e->name }} ({{ $e->employee_code }})</option>@endforeach</select></label>
    <label class="f"><span>Status</span><select name="status"><option value="">Semua</option>
      @foreach (\App\Services\AttendanceReport::STATUS as $k => $t)<option value="{{ $k }}" @selected($status === $k)>{{ $t }}</option>@endforeach</select></label>
    <button>Tampilkan</button>
  </form>
  <h2>Rekap</h2>
  <div class="ad-table"><table>
    <thead><tr><th>Karyawan</th><th>Hadir</th><th>Telat</th><th>Total telat</th><th>Tidak hadir</th></tr></thead>
    <tbody>
    @forelse ($recap as $r)
      <tr><td><strong>{{ $r->employee->name }}</strong><small>{{ $r->employee->employee_code }}</small></td><td>{{ $r->present }}</td><td>{{ $r->late }}</td><td>{{ $r->late_minutes }} menit</td><td>{{ $r->absent }}</td></tr>
    @empty
      <tr><td colspan="5">Belum ada karyawan.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  <p class="hint">Tidak hadir dihitung dari hari kerja shift sekarang, sampai kemarin. Izin, cuti, dan libur nasional belum dibedakan.</p>
  <h2>Rincian</h2>
  <div class="ad-table"><table>
    <thead><tr><th>Tanggal</th><th>Karyawan</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($rows as $a)
      <tr><td>{{ $a->work_date->locale('id')->translatedFormat('D, j M Y') }}</td><td>{{ $a->employee->name }}<small>{{ $a->shift?->name }}</small></td>
        <td>{{ $local($a->check_in_at)->format('H:i') }}</td>
        <td>{{ $local($a->check_out_at)?->format('H:i') ?? '-' }}@if ($a->check_out_at && $local($a->check_out_at)->toDateString() !== $a->work_date->toDateString())<small>besoknya</small>@endif</td>
        <td><span class="ad-tag {{ ['present' => 'ok', 'late' => 'warn'][$a->status] ?? '' }}">{{ \App\Services\AttendanceReport::STATUS[$a->status] ?? $a->status }}{{ $a->late_minutes ? " {$a->late_minutes} menit" : '' }}</span></td></tr>
    @empty
      <tr><td colspan="5">Tidak ada absen di rentang tanggal ini.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $rows->links() }}
</x-layout>
