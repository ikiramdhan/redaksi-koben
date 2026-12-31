@extends('layouts.app')
@section('judul', 'Rekap bulanan')
@section('sub', $terkunci ? 'Sudah dikunci' : ($bolehKunci ? 'Belum dikunci' : 'Bulan berjalan, nilai masih sementara'))
@section('isi')
@include('partials.bulan', ['alamat' => '/admin/rekap'])
<div class="tumpuk">
<div class="baris bungkus tak-cetak"><a class="tbl" href="/admin/rekap/unduh?bulan={{ $m }}"><x-ic n="unduh"/>Unduh Excel</a><button class="tbl p" type="button" onclick="print()">Cetak atau simpan PDF</button>@if($bolehKunci && ! $terkunci)<form method="post" action="/admin/rekap/kunci?bulan={{ $m }}">@csrf<button class="tbl k" data-tanya="Kunci rekap bulan ini? Setelah dikunci, nilainya tidak berubah lagi.">Kunci bulan ini</button></form>@endif</div>
<section class="kartu"><h2 style="margin-bottom:6px">Performa</h2>@include('admin._performa')</section>
@if($layouter->count())<section class="kartu"><h2 style="margin-bottom:12px">Kehadiran layouter</h2><div class="pisah">@foreach($layouter as $x)<div class="baris antara bungkus"><a href="/admin/akun/{{ $x['u']->id }}">{{ $x['u']->name }}</a><span class="kecil">Hadir <b>{{ $x['h']['hadir'] + $x['h']['tambahan'] }}</b>, izin <b>{{ $x['h']['izin'] }}</b>, alpha <b>{{ $x['h']['alpha'] }}</b></span></div>@endforeach</div></section>@endif
<div class="kisi k3">
<section class="kartu"><h2 style="margin-bottom:14px">Kehadiran 6 bulan</h2><div class="graf">@foreach($tren as $t)<div class="{{ $loop->last ? 'kini' : '' }}"><b>{{ $t['n'] === null ? '–' : round($t['n']).'%' }}</b><i style="height:{{ max(2, ($t['n'] ?? 0) * .78) }}%"></i>{{ $t['b']->translatedFormat('M') }}</div>@endforeach</div></section>
<section class="kartu"><h2 style="margin-bottom:14px">Jam masuk</h2>@php($mj = max(1, $jam->max()))<div class="graf" style="gap:3px">@foreach($jam as $j => $n)<div class="kini" title="Pukul {{ $j }}: {{ $n }}"><i style="height:{{ $n ? max(4, $n / $mj * 80) : 1 }}%"></i>{{ $j % 6 === 0 ? $j : "\u{00A0}" }}</div>@endforeach</div><p class="kecil redup" style="margin-top:8px">Hanya informasi, tidak memengaruhi nilai.</p></section>
<section class="kartu"><h2 style="margin-bottom:14px">Naskah per rubrik</h2>@php($mx = max(1, $rubrik->max('n')))<div class="tumpuk rapat">@foreach($rubrik as $r)<div class="baris"><span style="width:112px" class="kecil potong">{{ $r['nama'] }}</span><div class="batang isi"><i style="width:{{ $r['n'] / $mx * 100 }}%"></i></div><b class="angka">{{ $r['n'] }}</b></div>@endforeach</div></section>
</div></div>
@endsection
