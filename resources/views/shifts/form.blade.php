<x-layout :title="$shift->exists ? 'Edit shift '.$shift->name : 'Tambah shift'">
  <form class="ad-form" method="post" action="{{ $shift->exists ? route('shifts.update', $shift->id) : route('shifts.store') }}">
    @csrf @if ($shift->exists) @method('PUT') @endif
    <x-field name="name" label="Nama shift" :value="$shift->name" required maxlength="100" />
    <div class="two"><x-field name="start_time" type="time" label="Jam masuk" :value="substr($shift->start_time, 0, 5)" required />
      <x-field name="end_time" type="time" label="Jam pulang" :value="substr($shift->end_time, 0, 5)" hint="Boleh lewat tengah malam, misalnya 22:00 sampai 06:00." required /></div>
    <x-field name="late_tolerance_minutes" type="number" label="Toleransi telat (menit)" :value="$shift->late_tolerance_minutes" min="0" max="240" required />
    @php($days = array_map('intval', (array) old('work_days', $shift->work_days)))
    <fieldset class="ad-days"><legend>Hari kerja</legend>
      @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $i => $day)
        <label><input type="checkbox" name="work_days[]" value="{{ $i + 1 }}" @checked(in_array($i + 1, $days, true))> {{ $day }}</label>
      @endforeach
    </fieldset>
    @if ($shift->exists)<p class="hint">Perubahan berlaku untuk absen berikutnya. Absen yang sudah tercatat tidak berubah.</p>@endif
    <div class="nc-row"><button class="main">Simpan</button><a class="btn" href="{{ route('shifts.index') }}">Batal</a></div>
  </form>
</x-layout>
