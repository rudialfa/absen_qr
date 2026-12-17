<x-layout title="Akun saya">
  <p>{{ auth()->user()->email }}</p>
  <form class="ad-form" method="post" action="{{ route('account.update') }}">
    @csrf @method('PUT')
    <x-field name="current_password" type="password" label="Password sekarang" required autocomplete="current-password" />
    <x-field name="password" type="password" label="Password baru" hint="Minimal 8 karakter." required minlength="8" autocomplete="new-password" />
    <x-field name="password_confirmation" type="password" label="Ulangi password baru" required autocomplete="new-password" />
    <button class="main">Ganti password</button>
  </form>
</x-layout>
