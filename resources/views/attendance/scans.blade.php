<x-layout title="Riwayat scan">
  <p class="hint">Semua scan dari alat, termasuk yang ditolak.</p>
  <form class="nc-new" method="get">
    <label class="f"><span>Dari</span><input type="date" name="dari" value="{{ $range->from->toDateString() }}"></label>
    <label class="f"><span>Sampai</span><input type="date" name="sampai" value="{{ $range->to->toDateString() }}"></label>
    <label class="f"><span>Hasil</span><select name="hasil"><option value="">Semua</option>
      @foreach (\App\Enums\ScanResult::cases() as $r)<option value="{{ $r->value }}" @selected($result === $r->value)>{{ $r->message() }}</option>@endforeach</select></label>
    <button>Tampilkan</button>
  </form>
  <div class="ad-table"><table>
    <thead><tr><th>Waktu</th><th>Karyawan</th><th>Alat</th><th>Hasil</th></tr></thead>
    <tbody>
    @forelse ($logs as $l)
      <tr><td>{{ $l->scanned_at->setTimezone($company->timezone)->format('d/m/Y H:i:s') }}@if ($l->scanned_at->diffInMinutes($l->received_at) >= 5)<small>Dikirim terlambat (offline)</small>@endif</td>
        <td>{{ $l->employee?->name ?? 'Tidak dikenal' }}</td><td>{{ $l->device->name }}</td>
        <td><span class="ad-tag {{ $l->result->accepted() ? 'ok' : 'warn' }}">{{ $l->result->message() }}</span></td></tr>
    @empty
      <tr><td colspan="4">Belum ada scan di rentang tanggal ini.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $logs->links() }}
</x-layout>
