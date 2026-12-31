@extends('layouts.app')
@section('judul', 'Ringkasan kontributor')
@section('sub', now()->translatedFormat('l, j F Y'))
@section('isi')
@include('partials.belum-absen')
@php($hitung = fn ($s) => $hariIni->where('h', $s)->count())
@php($total = $status->sum())
@php($target = $orang->sum(fn ($x) => $x['p']['target']))
<div class="tumpuk">
@if($e)<section class="kartu gelap baris antara bungkus"><div class="isi" style="min-width:220px"><h2>{{ $e->deadline->isFuture() ? 'Deadline Edisi '.$e->number.' '.$e->deadlineText() : 'Sekarang Edisi '.$e->number.', '.$e->weekText() }}</h2><div class="kecil">{{ $orang->count() - $belum->count() }} dari {{ $orang->count() }} kontributor sudah mengirim naskah untuk edisi ini.@if($belum->count()) Belum: {{ $belum->map(fn ($u) => explode(' ', $u->name)[0])->join(', ') }}.@endif</div></div>@if($belum->count())<form method="post" action="/admin/ingatkan">@csrf<button class="tbl k" data-tanya="Kirim pengingat ke {{ $belum->count() }} orang?">Ingatkan sekarang</button></form>@endif</section>
@else<section class="kartu kuning baris antara bungkus"><h2>Belum ada edisi yang dibuka</h2><a class="tbl" href="/admin/edisi">Isi nomor edisi</a></section>@endif
<div class="kisi k2">
 <section class="kartu biru" style="position:relative;overflow:hidden"><img class="menara-admin" src="/img/menara.png" alt="" style="position:absolute;right:16px;top:18px;height:150px"><div style="position:relative"><div class="tebal">Naskah masuk bulan ini</div><div class="besar" style="font-size:68px;line-height:76px">{{ $total }}</div><p style="max-width:52%">dari target gabungan {{ $target }} naskah.</p></div><div class="enam">@foreach(['terkirim', 'diperiksa', 'revisi', 'siap', 'dilayout', 'selesai'] as $s)<a href="/editor?status={{ $s }}"><b style="font-size:19px">{{ $status[$s] ?? 0 }}</b><div class="kecil" style="font-weight:500;white-space:nowrap">{{ App\Models\Article::STATUS[$s] }}</div></a>@endforeach</div></section>
 <section class="kartu"><div class="baris antara"><h2>Hari ini</h2><a href="/admin/absensi">Lihat absensi</a></div><div class="baris" style="margin:14px 0">@foreach([['hadir', 'Hadir'], ['izin', 'Izin'], ['belum', 'Belum']] as [$s, $t])<div class="isi" style="background:var(--{{ ['hadir' => 'b1', 'izin' => 'k1', 'belum' => 'latar'][$s] }});border-radius:16px;padding:12px 14px"><b style="font-size:24px;line-height:28px">{{ $hitung($s) }}</b><div class="kecil">{{ $t }}</div></div>@endforeach</div>
 <div class="pisah">@foreach($hariIni->where('h', 'belum')->take(5) as $x)<div class="baris"><span class="ava">{{ $x['u']->initials() }}</span><div class="isi"><b>{{ $x['u']->name }}</b><div class="kecil redup potong">{{ $x['u']->rubrics->pluck('name')->join(', ') ?: $x['u']->rolesText() }}</div></div><span class="cip">Belum absen</span></div>@endforeach</div></section>
 <section class="kartu"><h2 style="margin-bottom:14px">Naskah per rubrik</h2><div class="tumpuk rapat">@php($mx = max(1, $rubrik->max('n')))@foreach($rubrik as $r)<div class="baris"><span style="width:130px" class="kecil">{{ $r['nama'] }}</span><div class="batang isi"><i style="width:{{ $r['n'] / $mx * 100 }}%"></i></div><b class="angka" style="width:22px;text-align:right">{{ $r['n'] }}</b></div>@endforeach</div></section>
 <section class="kartu"><h2 style="margin-bottom:14px">Izin menunggu keputusan</h2>@include('admin._izin', ['daftar' => $izin])
 @if($tanpaLink->count())<h2 style="margin:22px 0 10px">Belum ada link berita</h2><div class="pisah kecil">@foreach($tanpaLink as $a)<div><b>{{ $a->title }}</b><div class="redup">{{ $a->user->name }}, disetujui {{ $a->approved_at->diffForHumans() }}</div></div>@endforeach</div>@endif</section>
</div>
<section class="kartu"><div class="baris antara" style="margin-bottom:6px"><h2>Performa kontributor</h2><a href="/admin/rekap">Rekap bulanan</a></div>@include('admin._performa')</section>
</div>
@endsection
