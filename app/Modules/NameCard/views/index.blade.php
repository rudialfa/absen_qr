<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Name card</title>
  <link rel="stylesheet" href="{{ asset('vendor/namecard/namecard.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="nc">
@includeIf('partials.nav')
<div class="nc-wrap">
  <h1>Name card</h1>
  @if ($superAdmin)
    <p class="nc-note nc-top"><span>Superadmin, mengelola <strong>{{ $sample['company']['name'] }}</strong>. Semua template dan komponen terbuka.</span>
      <span class="nc-row"><a class="btn" href="{{ route('namecard.companies') }}">Ganti perusahaan</a><a class="btn" href="{{ route('namecard.admin.index') }}">Kelola template</a></span></p>
  @else
  <p class="hint">Paket Anda: <strong>{{ config("namecard.packages.$package.name") }}</strong>.
    {{ $customize ? 'Semua komponen desain bisa diubah.' : 'Warna kartu bisa diganti. Bebas desain tersedia di paket Premium.' }}</p>
  @endif

  <h2>Desain Anda</h2>
  <div class="nc-grid">
    @forelse ($designs as $d)
      <div class="nc-item">
        <div class="nc-thumb" data-design="{{ json_encode($d->design) }}"></div>
        <div class="nc-info">
          <div><strong>{{ $d->name }}</strong>@if ($d->in_app)<small>Tampil di aplikasi HP</small>@endif</div>
          <div class="nc-row">
            <a class="btn main" href="{{ route('namecard.print', $d->id) }}">Cetak</a>
            <a class="btn" href="{{ route('namecard.edit', $d->id) }}">{{ $customize || in_array($d->card_template_id, $unlocked, true) ? 'Edit' : 'Ganti warna' }}</a>
            @unless ($d->in_app)
              <form method="post" action="{{ route('namecard.app', $d->id) }}">@csrf <button>Pakai di aplikasi</button></form>
            @endunless
            <form method="post" action="{{ route('namecard.destroy', $d->id) }}" onsubmit="return confirm('Hapus desain ini?')">
              @csrf @method('DELETE') <button class="danger">Hapus</button>
            </form>
          </div>
        </div>
      </div>
    @empty
      <p>Belum ada desain. Pilih template di bawah untuk mulai.</p>
    @endforelse
  </div>

  @if ($customize)
    <div class="nc-row" style="margin-top:16px">
      @foreach (['portrait' => 'Desain kosong tegak', 'landscape' => 'Desain kosong mendatar'] as $key => $label)
        <form method="post" action="{{ route('namecard.store') }}">
          @csrf <input type="hidden" name="blank" value="{{ $key }}"><button>{{ $label }}</button>
        </form>
      @endforeach
    </div>
  @endif

  @foreach (config('namecard.packages') as $tier => $pack)
    @php($list = $templates->where('tier', $tier))
    @php($open = $access->covers($package, $tier))
    @continue($list->isEmpty())
    <div class="nc-top">
      <h2>Template {{ $tier === 'full' ? 'lainnya' : $pack['name'] }} ({{ $list->count() }})</h2>
      @unless ($open)
        <a class="btn main" href="{{ $pack['purchase_url'] }}">Buka dengan paket {{ $pack['name'] }}, {{ $pack['price'] }}</a>
      @endunless
    </div>
    <div class="nc-grid">
      @foreach ($list as $t)
        @php($can = $open || in_array($t->id, $unlocked, true))
        <div class="nc-item">
          <div class="nc-thumb{{ $can ? '' : ' nc-lock' }}" data-design="{{ json_encode($t->design) }}"></div>
          <div class="nc-info">
            <strong>{{ $t->name }}</strong>
            @if ($can)
              <form method="post" action="{{ route('namecard.store') }}">
                @csrf <input type="hidden" name="template_id" value="{{ $t->id }}"><button class="main">Pakai template</button>
              </form>
            @else
              <small>Terkunci</small>
            @endif
          </div>
        </div>
      @endforeach
    </div>
  @endforeach
</div>
@include('namecard::_thumbs')
</body>
</html>
