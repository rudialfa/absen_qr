<x-layout :title="$employee->exists ? 'Edit '.$employee->name : 'Tambah karyawan'">
  <form class="ad-form" method="post" enctype="multipart/form-data" action="{{ $employee->exists ? route('employees.update', $employee->id) : route('employees.store') }}">
    @csrf @if ($employee->exists) @method('PUT') @endif
    <div class="two"><x-field name="name" label="Nama" :value="$employee->name" required maxlength="150" />
      <x-field name="employee_code" label="ID karyawan" :value="$employee->employee_code" required maxlength="50" /></div>
    <div class="two"><x-field name="position" label="Jabatan" :value="$employee->position" maxlength="100" />
      <x-field name="department" label="Departemen" :value="$employee->department" maxlength="100" /></div>
    <div class="two"><x-field name="phone" label="Telepon" :value="$employee->phone" maxlength="30" />
      <label class="f"><span>Shift</span><select name="shift_id"><option value="">Belum diatur</option>
        @foreach ($shifts as $s)<option value="{{ $s->id }}" @selected((int) old('shift_id', $employee->shift_id) === $s->id)>{{ $s->name }} ({{ substr($s->start_time, 0, 5) }} - {{ substr($s->end_time, 0, 5) }})</option>@endforeach
      </select><small>Tanpa shift, karyawan belum bisa absen.</small></label></div>
    @if ($employee->photo)<img class="ad-photo" src="{{ asset('storage/'.$employee->photo) }}" alt="Foto {{ $employee->name }}">@endif
    <x-field name="photo" type="file" label="Foto untuk kartu" hint="JPG, PNG, atau WebP, maksimal 2 MB." accept="image/jpeg,image/png,image/webp" />
    <h2>Akun aplikasi karyawan</h2>
    <p class="hint">{{ $employee->user ? 'Karyawan ini sudah punya akun.' : 'Opsional. Dipakai nanti untuk login di aplikasi HP.' }}</p>
    <div class="two"><x-field name="email" type="email" label="Email" :value="$employee->user?->email" :required="(bool) $employee->user" autocomplete="off" />
      <x-field name="password" type="password" label="Password" :hint="$employee->user ? 'Kosongkan kalau tidak diganti.' : 'Minimal 8 karakter.'" autocomplete="new-password" /></div>
    <div class="nc-row"><button class="main">Simpan</button><a class="btn" href="{{ route('employees.index') }}">Batal</a></div>
  </form>
</x-layout>
