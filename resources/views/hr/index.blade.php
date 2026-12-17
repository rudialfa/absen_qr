<x-layout title="Akun HR">
  <x-slot:actions><a class="btn main" href="{{ route('hr.create') }}">Tambah akun HR</a></x-slot:actions>
  <div class="ad-table"><table>
    <thead><tr><th>Nama</th><th>Perusahaan</th><th></th></tr></thead>
    <tbody>
    @forelse ($users as $u)
      <tr><td><strong>{{ $u->name }}</strong>@unless ($u->is_active)<span class="ad-tag">Nonaktif</span>@endunless<small>{{ $u->email }}</small></td><td>{{ $u->company?->name }}</td>
        <td><div class="nc-row ad-end"><a class="btn" href="{{ route('hr.edit', $u->id) }}">Edit</a>
          <form method="post" action="{{ route('hr.toggle', $u->id) }}">@csrf <button @class(['danger' => $u->is_active])>{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form></div></td></tr>
    @empty
      <tr><td colspan="3">Belum ada akun HR.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $users->links() }}
</x-layout>
