<x-layout title="Karyawan">
  <x-slot:actions><a class="btn" href="{{ route('namecard.index') }}">Cetak kartu</a><a class="btn main" href="{{ route('employees.create') }}">Tambah karyawan</a></x-slot:actions>
  <form class="nc-new" method="get">
    <label class="f"><span>Cari nama atau ID</span><input type="search" name="cari" value="{{ $search }}"></label>
    <label class="f"><span>Status</span><select name="status">
      @foreach (['' => 'Aktif', 'nonaktif' => 'Nonaktif', 'semua' => 'Semua'] as $v => $t)<option value="{{ $v }}" @selected($status === $v)>{{ $t }}</option>@endforeach
    </select></label>
    <button>Tampilkan</button>
  </form>
  <div class="ad-table"><table>
    <thead><tr><th>Karyawan</th><th>Jabatan</th><th>Shift</th><th></th></tr></thead>
    <tbody>
    @forelse ($employees as $e)
      <tr>
        <td><div class="ad-person">
          @if ($e->photo)<img src="{{ asset('storage/'.$e->photo) }}" alt="" width="40" height="40" loading="lazy">@else<span aria-hidden="true">{{ mb_strtoupper(mb_substr($e->name, 0, 1)) }}</span>@endif
          <div><strong>{{ $e->name }}</strong><small>{{ $e->employee_code }}</small></div></div></td>
        <td>{{ $e->position ?? '-' }}<small>{{ $e->department }}</small></td>
        <td>@if ($e->shift){{ $e->shift->name }}@else<span class="ad-tag warn">Belum diatur</span>@endif</td>
        <td><div class="nc-row ad-end"><a class="btn" href="{{ route('employees.edit', $e->id) }}">Edit</a>
          <form method="post" action="{{ route('employees.toggle', $e->id) }}" @if ($e->is_active) onsubmit="return confirm('Nonaktifkan karyawan ini? QR kartunya langsung tidak berlaku.')" @endif>@csrf
            <button @class(['danger' => $e->is_active])>{{ $e->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form></div></td>
      </tr>
    @empty
      <tr><td colspan="4">{{ $search !== '' || $status !== '' ? 'Tidak ada karyawan yang cocok.' : 'Belum ada karyawan. Klik Tambah karyawan untuk mulai.' }}</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $employees->links() }}
</x-layout>
