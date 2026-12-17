<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Beranda</title>
  <link rel="stylesheet" href="{{ asset('vendor/namecard/namecard.css') }}">
</head>
<body class="nc">
<div class="nc-wrap">
  <div class="nc-top">
    <h1>{{ auth()->user()->company?->name ?? 'Superadmin' }}</h1>
    <form method="post" action="{{ route('logout') }}">@csrf <button>Keluar</button></form>
  </div>
  <p>Halo, {{ auth()->user()->name }}.</p>
  <div class="nc-row">
    @can('manage-name-card')<a class="btn main" href="{{ route('namecard.index') }}">Name card</a>@endcan
    @can('manage-card-templates')<a class="btn" href="{{ route('namecard.admin.index') }}">Kelola template</a>@endcan
  </div>
</div>
</body>
</html>
