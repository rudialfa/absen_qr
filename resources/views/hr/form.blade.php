<x-layout :title="$user->exists ? 'Edit akun HR' : 'Tambah akun HR'">
  <form class="ad-form" method="post" action="{{ $user->exists ? route('hr.update', $user->id) : route('hr.store') }}">
    @csrf @if ($user->exists) @method('PUT') @endif
    <x-field name="name" label="Nama" :value="$user->name" required maxlength="255" />
    <label class="f"><span>Perusahaan</span><select name="company_id" required><option value="">Pilih perusahaan</option>
      @foreach ($companies as $c)<option value="{{ $c->id }}" @selected((int) old('company_id', $user->company_id) === $c->id)>{{ $c->name }}</option>@endforeach
    </select></label>
    <x-field name="email" type="email" label="Email" :value="$user->email" required autocomplete="off" />
    <x-field name="password" type="password" label="Password" :hint="$user->exists ? 'Kosongkan kalau tidak diganti.' : 'Minimal 8 karakter.'" :required="! $user->exists" autocomplete="new-password" />
    <div class="nc-row"><button class="main">Simpan</button><a class="btn" href="{{ route('hr.index') }}">Batal</a></div>
  </form>
</x-layout>
