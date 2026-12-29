<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>@yield('judul', 'Masuk') · Redaksi Koben</title>
<meta name="theme-color" content="#FFFFFF"><meta name="robots" content="noindex"><meta name="referrer" content="no-referrer">
<link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/img/favicon.png"><link rel="apple-touch-icon" href="/img/apple.png">
<link rel="stylesheet" href="/app.css?v={{ filemtime(public_path('app.css')) }}">
</head>
<body class="depan">
<script>
// iPhone versi baru menaruh halaman di bawah status bar tanpa memberi tahu tingginya. Isi sendiri kalau begitu.
if (navigator.standalone) { const d = document.createElement('div'); d.style.cssText = 'position:fixed;top:0;height:env(safe-area-inset-top)'; document.body.append(d); if (!d.offsetHeight && screen.height - innerHeight < 10) document.documentElement.style.setProperty('--atas', screen.height >= 812 ? '50px' : '20px'); d.remove(); }
</script>
<main class="koran">
 <div class="pita"><span>{{ App\Support\Setelan::get('alamat_epaper') }}</span><b>GRATIS!</b></div>
 <div class="mast"><img src="/img/kepala.png" width="1710" height="182" alt="Kota Benteng">
 @if($k)<div class="tgl"><strong>{{ $k['tanggal'] }}</strong><div>{{ $k['atas'] }}<em>{{ $k['hari'] }}</em><small>{{ $k['bawah'] }}</small></div></div>@endif</div>
 <div class="edisi"><span>{{ $k ? 'Edisi '.$k['edisi']->number : 'Redaksi' }}</span>@if($k)<b class="pd">{{ $k['pekan'] }}</b><b class="pj">{{ $k['panjang'] }}</b>@endif<span>12 Halaman</span></div>
 @yield('isi')
</main>
<script src="/app.js?v={{ filemtime(public_path('app.js')) }}"></script>
</body>
</html>
