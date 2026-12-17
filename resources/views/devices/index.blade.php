<x-layout title="Alat absensi">
  @if ($token = session('token'))
    <div class="nc-note ad-token" role="status">
      <strong>Token untuk {{ $token['name'] }}</strong>
      <p>Salin sekarang untuk dimasukkan ke kode ESP32. Setelah halaman ini ditutup, token tidak bisa dilihat lagi.</p>
      <input readonly aria-label="Token alat" value="{{ $token['value'] }}" onclick="this.select()">
    </div>
  @endif
  <form class="nc-new" method="post" action="{{ route('devices.store') }}">
    @csrf
    <label class="f"><span>Nama alat baru</span><input name="name" required maxlength="100" placeholder="Pintu depan"></label>
    <label class="f"><span>Lokasi</span><input name="location" maxlength="150" placeholder="Lobi lantai 1"></label>
    <button class="main">Tambah alat</button>
  </form>
  <div class="nc-grid wide" style="margin-top:20px">
    @forelse ($devices as $d)
      <section class="nc-item"><div class="nc-info">
        <x-online :device="$d" />
        <form class="nc-form" method="post" action="{{ route('devices.update', $d->id) }}">
          @csrf @method('PUT')
          <label class="f"><span>Nama</span><input name="name" required maxlength="100" value="{{ $d->name }}"></label>
          <label class="f"><span>Lokasi</span><input name="location" maxlength="150" value="{{ $d->location }}"></label>
          <div><button>Simpan</button></div>
        </form>
        <div class="nc-row">
          <form method="post" action="{{ route('devices.token', $d->id) }}" onsubmit="return confirm('Ganti token? Alat ini berhenti mengirim scan sampai token barunya dipasang.')">@csrf <button>Ganti token</button></form>
          <form method="post" action="{{ route('devices.toggle', $d->id) }}">@csrf <button @class(['danger' => $d->is_active])>{{ $d->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
        </div>
      </div></section>
    @empty
      <p>Belum ada alat. Tambahkan lewat formulir di atas untuk mendapat tokennya.</p>
    @endforelse
  </div>
</x-layout>
