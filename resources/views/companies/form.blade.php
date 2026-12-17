<x-layout :title="$package === null ? 'Profil perusahaan' : ($subject->exists ? 'Edit '.$subject->name : 'Tambah perusahaan')">
  <form class="ad-form" method="post" enctype="multipart/form-data" action="{{ $action }}">
    @csrf @if ($subject->exists) @method('PUT') @endif
    <p class="hint">Data ini tampil di name card.</p>
    <x-field name="name" label="Nama perusahaan" :value="$subject->name" required maxlength="150" />
    <x-field name="address" label="Alamat" :value="$subject->address" maxlength="255" />
    <div class="two"><x-field name="phone" label="Telepon" :value="$subject->phone" maxlength="30" /><x-field name="email" type="email" label="Email" :value="$subject->email" /></div>
    <div class="two"><x-field name="website" label="Website" :value="$subject->website" />
      <label class="f"><span>Zona waktu</span><select name="timezone">
        @foreach (\App\Http\Controllers\CompanyController::TIMEZONES as $tz => $label)<option value="{{ $tz }}" @selected(old('timezone', $subject->timezone) === $tz)>{{ $label }}</option>@endforeach
      </select></label></div>
    @if ($subject->logo)<img class="ad-photo" src="{{ asset('storage/'.$subject->logo) }}" alt="Logo {{ $subject->name }}">@endif
    <x-field name="logo" type="file" label="Logo" hint="PNG transparan paling bagus, maksimal 2 MB." accept="image/jpeg,image/png,image/webp" />
    @if ($package !== null)
      <label class="f"><span>Paket name card</span><select name="package">
        @foreach (config('namecard.packages') as $key => $p)<option value="{{ $key }}" @selected(old('package', $package) === $key)>{{ $p['name'] }}</option>@endforeach
      </select></label>
    @endif
    <div class="nc-row"><button class="main">Simpan</button>@if ($package !== null)<a class="btn" href="{{ route('companies.index') }}">Batal</a>@endif</div>
  </form>
</x-layout>
