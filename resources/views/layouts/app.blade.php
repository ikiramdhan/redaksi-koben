@php
 $u = auth()->user();
 $kon = $u->has('kontributor');
 $menu = array_values(array_filter([
  $kon ? ['/', 'Beranda', 'rumah'] : null,
  $u->has('admin') ? ['/admin', 'Ringkasan', $kon ? 'grafik' : 'rumah'] : null,
  $kon ? ['/naskah', 'Naskah', 'naskah'] : null,
  $kon ? ['/absensi', 'Absensi', 'kalender'] : null,
  $u->has('editor', 'admin') ? ['/editor', 'Antrean', 'naskah'] : null,
  $u->has('layouter', 'admin') ? ['/layout', 'Layout', 'papan'] : null,
  $kon ? ['/performa', 'Performa', 'grafik'] : null,
  $kon ? ['/link-berita', 'Link berita', 'link'] : null,
  ...($u->has('admin') ? [['/admin/absensi', $kon ? 'Absensi tim' : 'Absensi', 'kalender'], ['/admin/rekap', 'Rekap', 'grafik'], ['/admin/akun', 'Akun', 'orang'], ['/admin/edisi', 'Edisi', 'jam'], ['/admin/rubrik', 'Rubrik', 'rubrik'], ['/admin/titik', 'Titik absen', 'titik'], ['/admin/pengaturan', 'Pengaturan', 'atur']] : []),
 ]));
 $kini = '/'.trim(request()->path(), '/');
 $aktif = collect($menu)->pluck(0)->filter(fn ($p) => $p === $kini || ($p !== '/' && $p !== '/admin' && str_starts_with($kini, $p.'/')) )->sortByDesc(fn ($p) => strlen($p))->first();
 $n = $u->notifs()->whereNull('read_at')->count();
 $muat = count($menu) > 4 ? 4 : count($menu);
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
   <div class="baris">@yield('aksi')<a class="lonceng" href="/notifikasi" aria-label="Pemberitahuan{{ $n ? ', '.$n.' belum dibaca' : '' }}"><x-ic n="lonceng"/>@if($n)<b>{{ min($n, 99) }}</b>@endif</a></div>
  </header>
  @if(session('ok'))<div class="pesan" role="status">{{ session('ok') }}</div>@endif
  @if(session('gagal'))<div class="pesan gagal" role="alert">{{ session('gagal') }}</div>@endif
  @if($errors->any() && ! View::hasSection('galat-sendiri'))<div class="pesan gagal" role="alert">{{ $errors->first() }}</div>@endif
  @yield('isi')
 </main>
</div>
<div class="bawah">
 <nav class="pil" aria-label="Menu bawah">
  @foreach(array_slice($menu, 0, $muat) as [$p, $t, $i])<a href="{{ $p }}" @if($aktif === $p) aria-current="page" @endif><x-ic :n="$i"/>{{ $t }}</a>@endforeach
  <details><summary><x-ic n="menu"/>Lainnya</summary><div>
   @foreach(array_slice($menu, $muat) as [$p, $t, $i])<a href="{{ $p }}"><x-ic :n="$i"/>{{ $t }}</a>@endforeach
   <form method="post" action="/keluar">@csrf<button data-keluar><x-ic n="keluar"/>Keluar</button></form></div></details>
 </nav>
 @if($kon)<form method="post" action="/naskah">@csrf<button class="tambah" aria-label="Tulis naskah baru"><x-ic n="tambah" style="width:26px;height:26px"/></button></form>@endif
</div>
<script src="/app.js?v={{ filemtime(public_path('app.js')) }}"></script>
@stack('skrip')
</body>
</html>
