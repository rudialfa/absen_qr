<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Masuk</title>
  <link rel="stylesheet" href="{{ asset('vendor/namecard/namecard.css') }}">
</head>
<body class="nc">
<div class="nc-wrap" style="max-width:400px;padding-top:12vh">
  <h1>Masuk</h1>
  @error('email')<p class="nc-note bad" role="alert">{{ $message }}</p>@enderror
  <form method="post" action="{{ route('login') }}" style="margin-top:20px">
    @csrf
    <label class="f"><span>Email</span><input type="email" name="email" required autofocus autocomplete="username" value="{{ old('email') }}"></label>
    <label class="f"><span>Password</span><input type="password" name="password" required autocomplete="current-password"></label>
    <p><label><input type="checkbox" name="remember" value="1" style="width:auto"> Ingat saya</label></p>
    <button class="main">Masuk</button>
  </form>
</div>
</body>
</html>
