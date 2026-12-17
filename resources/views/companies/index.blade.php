<x-layout title="Perusahaan">
  <x-slot:actions><a class="btn main" href="{{ route('companies.create') }}">Tambah perusahaan</a></x-slot:actions>
  <div class="ad-table"><table>
    <thead><tr><th>Perusahaan</th><th>Paket</th><th>Karyawan aktif</th><th>Alat</th><th></th></tr></thead>
    <tbody>
    @forelse ($companies as $c)
      <tr>
        <td><strong>{{ $c->name }}</strong>@unless ($c->is_active)<span class="ad-tag">Nonaktif</span>@endunless</td>
        <td>{{ config('namecard.packages.'.$packages[$c->id].'.name') }}</td><td>{{ $c->employees_count }}</td><td>{{ $c->devices_count }}</td>
        <td><div class="nc-row ad-end">
          <form method="post" action="{{ route('companies.select', $c->id) }}">@csrf <button class="main">Kelola</button></form>
          <a class="btn" href="{{ route('companies.edit', $c->id) }}">Edit</a>
          <form method="post" action="{{ route('companies.toggle', $c->id) }}" @if ($c->is_active) onsubmit="return confirm('Nonaktifkan perusahaan ini? HR, karyawan, dan alatnya tidak bisa masuk.')" @endif>@csrf
            <button @class(['danger' => $c->is_active])>{{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form></div></td>
      </tr>
    @empty
      <tr><td colspan="5">Belum ada perusahaan.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $companies->links() }}
</x-layout>
