<x-layout title="Shift">
  <x-slot:actions><a class="btn main" href="{{ route('shifts.create') }}">Tambah shift</a></x-slot:actions>
  <div class="ad-table"><table>
    <thead><tr><th>Shift</th><th>Jam</th><th>Hari kerja</th><th>Karyawan</th><th></th></tr></thead>
    <tbody>
    @forelse ($shifts as $s)
      <tr>
        <td><strong>{{ $s->name }}</strong></td>
        <td>{{ substr($s->start_time, 0, 5) }} - {{ substr($s->end_time, 0, 5) }}<small>Toleransi {{ $s->late_tolerance_minutes }} menit{{ $s->end_time < $s->start_time ? ', selesai besoknya' : '' }}</small></td>
        <td>{{ collect($s->work_days)->map(fn ($d) => ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'][$d - 1])->join(', ') }}</td>
        <td>{{ $s->employees_count }}</td>
        <td><div class="nc-row ad-end"><a class="btn" href="{{ route('shifts.edit', $s->id) }}">Edit</a>
          <form method="post" action="{{ route('shifts.destroy', $s->id) }}" onsubmit="return confirm('Hapus shift ini?')">@csrf @method('DELETE') <button class="danger">Hapus</button></form></div></td>
      </tr>
    @empty
      <tr><td colspan="5">Belum ada shift. Buat shift dulu sebelum menambah karyawan.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</x-layout>
