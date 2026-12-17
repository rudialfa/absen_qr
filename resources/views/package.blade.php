<x-layout :title="'Paket '.$pack['name']">
  <p>{{ $pack['price'] }}, minimal {{ $pack['templates'] }} template{{ $pack['name'] === 'Premium' ? ' premium' : '' }} dan bebas mengubah desain.</p>
  <p class="nc-note">Pembayaran online belum tersedia. Hubungi admin aplikasi untuk mengaktifkan paket ini.</p>
  <p><a class="btn" href="{{ route('namecard.index') }}">Kembali ke name card</a></p>
</x-layout>
