@extends('layouts.app')
@section('judul', 'Halo, '.explode(' ', auth()->user()->name)[0])
@section('sub', now()->translatedFormat('l, j F Y'))
@section('isi')
<div class="kisi lebar-kiri"><div class="tumpuk">
 @foreach($potong as $a)<a class="kartu baris" style="background:var(--m1)" href="/naskah/{{ $a->id }}"><x-ic n="naskah"/><div class="isi"><h3>Datang ke meja {{ $a->cutter?->name ?? 'layouter' }} untuk memotong naskah</h3><div class="kecil">{{ $a->title }}, {{ $a->placeText() }}</div></div></a>@endforeach
 @if($edisi)
 @php($d = (int) now()->startOfDay()->diffInDays($edisi->deadline->copy()->startOfDay(), false))
 <a class="kartu {{ $d <= 2 && $edisi->deadline->isFuture() ? 'kuning' : '' }} baris" href="/naskah"><x-ic n="jam"/><div class="isi"><h3>{{ $edisi->deadline->isFuture() ? 'Deadline Edisi '.$edisi->number.' '.$edisi->deadlineText() : 'Sekarang Edisi '.$edisi->number.', '.$edisi->weekText() }}</h3>@if($revisi || $draf)<div class="kecil">Ada {{ implode(' dan ', array_filter([$revisi ? $revisi.' revisi' : null, $draf ? $draf.' draf' : null])) }}.</div>@elseif($edisi->deadline->isFuture())<div class="kecil">Kirim naskah dan foto setiap hari.</div>@endif</div></a>
 @endif
 <section class="kartu biru absen-kartu"><img src="/img/menara3d.webp" alt="">
  <div style="position:relative"><div class="tebal">Absen hari ini</div>
  <h2>@if($absen) Sudah absen @elseif($hari === 'izin') Kamu izin @elseif($hari === 'menunggu') Izin diproses @elseif($hari === 'libur') Hari libur @else Kamu belum absen @endif</h2>
  <p style="max-width:180px">@if($absen) Pukul {{ $absen->checked_at?->format('H.i') ?? '–' }} @else Bebas jam berapa pun sampai 23.59 @endif</p></div>
  <div class="absen-pil" style="margin-top:22px"><span>{{ $absen->location_name ?? ($titik->count() === 1 ? $titik[0]->name : ($titik->count() ? $titik->count().' titik absen' : 'Titik belum diisi')) }}<br><span class="redup" style="font-weight:500">{{ $absen ? ($absen->distance !== null ? $absen->distance.' m dari titik' : 'Dikoreksi admin') : ($titik->count() ? 'radius '.$titik->min('radius').' m' : 'hubungi admin') }}</span></span>
  @if($absen)<a class="tbl" href="/absensi">Lihat</a>@else<a class="tbl" href="/absen">Masuk</a>@endif</div>
 </section>
 @if($tanpaLink)<a class="kartu baris" href="/link-berita"><x-ic n="link"/><div class="isi"><h3>{{ $tanpaLink }} naskah belum punya link berita</h3><div class="kecil redup">Posting di kobennews.id, lalu lampirkan linknya.</div></div></a>@endif
</div><div class="tumpuk">
 <a class="kartu" href="/performa"><div class="baris antara"><h2>Performa {{ now()->translatedFormat('F') }}</h2><span class="redup kecil">Sementara</span></div>
  <div class="baris" style="gap:20px;margin-top:14px"><div><div class="besar">{{ App\Support\Performa::angka($p['nilai']) }}</div><span class="cip {{ Str::slug($p['kategori']) }}" style="margin-top:8px">{{ $p['kategori'] }}</span></div><div class="isi">@include('performa._batang')</div></div></a>
 <div class="baris antara"><h2>Naskah terakhir</h2><a href="/naskah">Lihat semua</a></div>
 <div class="daftar">@forelse($naskah as $a)@include('naskah._kartu')@empty<div class="kartu kosong">Belum ada naskah. Tulis yang pertama lewat tombol di bawah ini.<form method="post" action="/naskah" style="margin-top:14px">@csrf<button class="tbl b">Tulis naskah</button></form></div>@endforelse</div>
</div></div>
@endsection
