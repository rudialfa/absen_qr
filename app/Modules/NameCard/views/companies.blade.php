<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Pilih perusahaan</title>
  <link rel="stylesheet" href="{{ asset('vendor/namecard/namecard.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="nc">
@includeIf('partials.nav')
<div class="nc-wrap">
  <div class="nc-top"><h1>Pilih perusahaan</h1><a class="btn" href="{{ route('namecard.admin.index') }}">Kelola template</a></div>
  @if ($companies)
    <form class="nc-new" method="post" action="{{ route('namecard.company') }}">
      @csrf
      <label class="f"><span>Perusahaan yang name card-nya akan dikelola</span><select name="company_id" required>
        @foreach ($companies as $id => $name)<option value="{{ $id }}" @selected((int) session('namecard.company_id') === $id)>{{ $name }}</option>@endforeach
      </select></label>
      <button class="main">Buka name card</button>
    </form>
  @else
    <p class="nc-note">Belum ada perusahaan.</p>
  @endif
</div>
</body>
</html>
