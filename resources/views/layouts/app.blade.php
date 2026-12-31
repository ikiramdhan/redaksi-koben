@php
 $u = auth()->user();
 $kon = $u->has('kontributor');
 $absen = $u->ikutAbsen();
 $menu = array_values(array_filter([
  $kon ? ['/', 'Beranda', 'rumah'] : null,
  $kon ? ['/naskah', 'Naskah', 'naskah'] : null,
  $kon ? ['/absensi', 'Absensi', 'kalender'] : null,
  $kon ? ['/performa', 'Performa', 'grafik'] : null,
  $u->has('admin') ? ['/admin', 'Ringkasan', 'rumah'] : null,
  $u->has('editor', 'admin') ? ['/editor', 'Antrean', 'naskah'] : null,
  $u->has('layouter', 'admin') ? ['/layout', 'Layout', 'papan'] : null,
  $absen && ! $kon ? ['/absensi', 'Absensi', 'kalender'] : null,
  $kon ? ['/link-berita', 'Link berita', 'link'] : null,
  ...($u->has('admin') ? [['/admin/absensi', $absen ? 'Absensi tim' : 'Absensi', 'kalender'], ['/admin/rekap', 'Rekap', 'grafik'], ['/admin/akun', 'Akun', 'orang'], ['/admin/edisi', 'Edisi', 'jam'], ['/admin/rubrik', 'Rubrik', 'rubrik'], ['/admin/susunan', 'Susunan', 'papan'], ['/admin/titik', 'Titik absen', 'titik'], ['/admin/pengaturan', 'Pengaturan', 'atur']] : []),
 ]));
 if (preg_match('/Android/', (string) request()->userAgent()) && ! App\Http\Controllers\AplikasiController::dariAplikasi(request()) && App\Http\Controllers\AplikasiController::versi()) $menu[] = ['/android', 'Aplikasi Android', 'unduh'];
 $kini = '/'.trim(request()->path(), '/');
 $aktif = collect($menu)->pluck(0)->filter(fn ($p) => $p === $kini || ($p !== '/' && $p !== '/admin' && str_starts_with($kini, $p.'/')) )->sortByDesc(fn ($p) => strlen($p))->first();
 $n = $u->notifs()->whereNull('read_at')->count();
@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>@yield('judul', 'Beranda') · Redaksi Koben</title>
<meta name="csrf-token" content="{{ csrf_token() }}"><meta name="theme-color" content="#EEF4FE"><meta name="robots" content="noindex">
<link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/img/favicon.png"><link rel="apple-touch-icon" href="/img/apple.png">
<link rel="stylesheet" href="/app.css?v={{ filemtime(public_path('app.css')) }}">
@stack('kepala')
</head>
<body>
<script>
// iPhone versi baru menaruh halaman di bawah status bar tanpa memberi tahu tingginya. Isi sendiri kalau begitu.
if (navigator.standalone) { const d = document.createElement('div'); d.style.cssText = 'position:fixed;top:0;height:env(safe-area-inset-top)'; document.body.append(d); if (!d.offsetHeight && screen.height - innerHeight < 10) document.documentElement.style.setProperty('--atas', screen.height >= 812 ? '50px' : '20px'); d.remove(); }
</script>
<div class="app">
 <aside class="samping">
  <img src="/img/logo.png" width="1000" height="610" alt="Koran Kota Benteng">
  <nav aria-label="Menu utama">@foreach($menu as [$p, $t, $i])<a href="{{ $p }}" @if($aktif === $p) aria-current="page" @endif><x-ic :n="$i"/>{{ $t }}</a>@endforeach</nav>
  <div class="aku"><div class="baris"><span class="ava k">{{ $u->initials() }}</span><div class="isi"><div class="tebal potong">{{ $u->name }}</div><div class="kecil redup">{{ $u->rolesText() }}</div></div></div>
  <form method="post" action="/keluar">@csrf<button class="taut" data-keluar>Keluar</button></form></div>
 </aside>
 <main class="utama">
  <header class="kepala">
   <div class="baris isi">@hasSection('balik')<a class="lonceng" href="@yield('balik')" aria-label="Kembali"><x-ic n="balik"/></a>@endif<div class="isi"><h1>@yield('judul')</h1><div class="redup">@yield('sub')</div></div></div>
   <div class="baris">@yield('aksi')<a class="lonceng" href="/notifikasi" aria-label="Pemberitahuan{{ $n ? ', '.$n.' belum dibaca' : '' }}"><x-ic n="lonceng"/>@if($n)<b>{{ min($n, 99) }}</b>@endif</a>
   <details class="lainnya hp-saja"><summary class="lonceng" aria-label="Menu lainnya"><x-ic n="menu"/></summary><div>
    <p class="kecil redup">{{ $u->name }}<br>{{ $u->rolesText() }}</p>
    @foreach(array_slice($menu, 4) as [$p, $t, $i])<a href="{{ $p }}" @if($aktif === $p) aria-current="page" @endif><x-ic :n="$i"/>{{ $t }}</a>@endforeach
    <form method="post" action="/keluar">@csrf<button data-keluar><x-ic n="keluar"/>Keluar</button></form></div></details></div>
  </header>
  @if(session('ok'))<div class="pesan" role="status">{{ session('ok') }}</div>@endif
  @if(session('gagal'))<div class="pesan gagal" role="alert">{{ session('gagal') }}</div>@endif
  @if($errors->any() && ! View::hasSection('galat-sendiri'))<div class="pesan gagal" role="alert">{{ $errors->first() }}</div>@endif
  @yield('isi')
 </main>
</div>
@if(count($menu) > 1)<div class="bawah">
 @php($utama = array_slice($menu, 0, 4))
 <nav class="pil" aria-label="Menu bawah">
  @foreach($utama as $i => [$p, $t, $ik])
  @if($kon && $i === 2)<form method="post" action="/naskah">@csrf<button class="tambah" aria-label="Tulis naskah baru"><x-ic n="tambah"/></button></form>@endif
  <a href="{{ $p }}" @if($aktif === $p) aria-current="page" @endif><x-ic :n="$ik"/>{{ $t }}</a>
  @endforeach
 </nav>
</div>@endif
<script src="/app.js?v={{ filemtime(public_path('app.js')) }}"></script>
@stack('skrip')
</body>
</html>
