@extends('layouts.app')
@section('judul', 'Susunan halaman')
@section('sub', $e ? 'Berlaku mulai Edisi '.$e->number : 'Belum ada edisi yang dibuka')
@section('isi')
@if(! $e)<div class="kartu kosong">Buka edisi dulu di menu Edisi, lalu atur susunan halamannya.</div>@else
<div class="kisi lebar-kanan"><div class="papan">@foreach($hal as $i => $x)<a class="lembar" href="/admin/susunan?hal={{ $i }}#atur" @if($i === $pilih) aria-current="true" @endif>@include('partials.denah', ['naskah' => $x['naskah'], 'status' => 'siap', 'susun' => $x['susun']])<div class="tebal" style="font-size:18px">{{ $i }}</div><div class="kecil">{{ $x['rubrik'] }}</div><div class="kecil redup">{{ array_sum($x['susun']) }} posisi</div></a>@endforeach</div>
<form method="post" action="/admin/susunan" class="kartu tumpuk" id="atur">@csrf<input type="hidden" name="hal" value="{{ $pilih }}">
 <div><h2>Halaman {{ $pilih }}, {{ $hal[$pilih]['rubrik'] }}</h2><p class="kecil redup">Isi 0 kalau posisinya tidak ada.</p></div>
 <div id="denah-atur" data-isi="{{ $hal[$pilih]['naskah']->pluck('title', 'position')->toJson() }}">@include('partials.denah', ['naskah' => $hal[$pilih]['naskah'], 'status' => 'siap', 'susun' => $hal[$pilih]['susun'], 'rinci' => true])</div>
 <div class="pisah">@foreach(App\Support\Susunan::JENIS as $k => [$t, $maks])<div class="baris antara"><label for="s-{{ $k }}" style="margin:0">{{ $t }}</label><div class="hitung"><button type="button" data-ubah="-1" aria-label="Kurangi {{ $t }}">−</button><input id="s-{{ $k }}" name="slot[{{ $k }}]" data-jenis="{{ $k }}" data-nama="{{ $t }}" type="number" inputmode="numeric" min="0" max="{{ $maks }}" value="{{ old('slot.'.$k, $hal[$pilih]['susun'][$k]) }}" required><button type="button" data-ubah="1" aria-label="Tambah {{ $t }}">+</button></div></div>@endforeach</div>
 <p class="pesan gagal" id="lepas" role="status" style="margin:0" hidden></p>
 <details><summary class="taut kecil" style="cursor:pointer">Pakai susunan ini di halaman lain juga</summary><div class="nomor">@foreach($hal as $i => $x)@if($i !== $pilih)<label><input type="checkbox" name="juga[]" value="{{ $i }}"><span>{{ $i }}</span></label>@endif @endforeach</div></details>
 <button class="tbl b penuh">Simpan susunan</button><p class="kecil redup">Dipakai juga di edisi berikutnya sampai kamu ubah lagi. Edisi yang sudah selesai tidak ikut berubah.</p>
</form></div>@endif
@endsection
@push('skrip')<script src="/susunan.js?v={{ @filemtime(public_path('susunan.js')) }}"></script>@endpush
