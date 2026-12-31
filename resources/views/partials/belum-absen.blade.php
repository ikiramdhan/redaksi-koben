{{-- Kontributor sudah punya kartu absen besar di beranda. Ini untuk layouter. --}}
@if(auth()->user()->ikutAbsen() && ! auth()->user()->has('kontributor') && App\Support\Kehadiran::hariIni(auth()->user()) === 'belum')
<a class="kartu kuning baris" href="/absen" style="margin-bottom:16px"><x-ic n="titik"/><div class="isi"><h3>Kamu belum absen hari ini</h3><div class="kecil">Absen lewat ponsel di titik absen, jamnya bebas.</div></div></a>
@endif
