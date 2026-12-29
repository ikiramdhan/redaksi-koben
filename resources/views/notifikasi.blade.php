@extends('layouts.app')
@section('judul', 'Notifikasi')
@section('isi')
<div class="tumpuk" style="max-width:720px">
 <div class="kartu baris antara bungkus" id="izin-push" data-kunci="{{ $kunci }}" hidden><div class="isi"><h3>Terima di perangkat ini</h3><p class="redup kecil">Pengingat deadline dan kabar naskah muncul walau aplikasi ditutup.</p></div><button class="tbl b kc" type="button">Aktifkan</button></div>
 @forelse($daftar as $x)
 <a class="kartu" href="{{ $x->url ?: '/' }}"><div class="baris antara"><h3>@if(! $x->read_at)<span style="color:var(--biru)" aria-label="Baru">●</span> @endif{{ $x->title }}</h3><span class="kecil redup" style="white-space:nowrap">{{ $x->created_at->diffForHumans() }}</span></div><p class="redup">{{ $x->body }}</p></a>
 @empty<div class="kartu kosong">Belum ada pemberitahuan.</div>@endforelse
</div>
@endsection
