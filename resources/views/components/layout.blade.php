@props(['title'])
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ $title }}</title>
  <link rel="stylesheet" href="{{ asset('vendor/namecard/namecard.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="nc">
@include('partials.nav')
<main class="nc-wrap">
  <div class="nc-top"><h1>{{ $title }}</h1>@isset($actions)<div class="nc-row">{{ $actions }}</div>@endisset</div>
  @if (session('ok'))<p class="nc-note" role="status">{{ session('ok') }}</p>@endif
  @if ($errors->any())<p class="nc-note bad" role="alert">{{ $errors->first() }}</p>@endif
  {{ $slot }}
</main>
</body>
</html>
