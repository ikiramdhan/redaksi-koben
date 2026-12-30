@extends('layouts.app')
@section('judul', $a->title)
@section('sub', $a->rubric->name.', '.$a->placeText().($a->edition ? ', Edisi '.$a->edition->number : ''))
@section('balik', '/naskah')
@section('isi')
<div class="kisi lebar-kanan"><div class="tumpuk">
 @if($a->cut_at)<div class="pesan pangkas" style="margin:0"><b>Naskah ini siap dipotong.</b> Isinya melebihi kolom. Datang ke meja {{ $a->cutter?->name ?? 'layouter' }} untuk memotongnya langsung di InDesign.</div>@endif
 @if($a->status === 'ditolak')<div class="pesan gagal" style="margin:0">Naskah ditolak. {{ $a->editor_note }}</div>@endif
 <section class="kartu"><div class="teks">{{ $a->body }}</div></section>
 @if($a->photos->count())<section class="kartu"><h2 style="margin-bottom:14px">Foto</h2><div class="foto">@foreach($a->photos as $p)@include('naskah._foto')@endforeach</div></section>@endif
</div><div class="tumpuk"><section class="kartu tumpuk rapat"><div class="baris bungkus"><span class="cip {{ $a->status }}">{{ $a->statusText() }}</span>@if($a->reserve)<span class="cip cadangan">Cadangan</span>@endif @if($a->late)<span class="cip">Terlambat</span>@endif</div><p class="redup kecil">{{ $a->words() }} kata, {{ $a->photos->count() }} foto</p>
 @if($a->news_url)<a href="{{ $a->news_url }}" target="_blank" rel="noopener">Buka di kobennews.id</a>@elseif($a->approved())<a class="tbl b" href="/link-berita">Lampirkan link berita</a>@endif</section>
 @include('partials.riwayat')</div></div>
@endsection
