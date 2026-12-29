@extends('layouts.app')
@section('judul', 'Titik absen')
@section('sub', 'Kontributor hanya bisa absen di dalam radius titik ini')
@push('kepala')<link rel="stylesheet" href="/vendor/leaflet/leaflet.css">@endpush
@section('isi')
<div class="tumpuk" style="max-width:900px">
@foreach($daftar->push(new App\Models\Location(['active' => true, 'for_all' => true, 'radius' => 30])) as $x)
<details class="kartu" @if(! $x->id && $daftar->count() === 1 || (! $x->id && $errors->any())) open @endif><summary class="ringkas"><b>{{ $x->id ? $x->name : '+ Tambah titik' }}</b>@if($x->id && ! $x->active)<span class="cip">Nonaktif</span>@endif @if($x->id)<span class="redup kecil" style="flex-basis:100%">Radius {{ $x->radius }} m, {{ $x->for_all ? 'semua kontributor' : $x->users->count().' orang' }}</span>@endif</summary>
<form method="post" action="/admin/titik{{ $x->id ? '/'.$x->id : '' }}" class="tumpuk" style="margin-top:16px" data-peta>@csrf @if($x->id) @method('put') @endif
 <div class="dua"><div><label for="n{{ $x->id }}">Nama titik</label><input class="in" id="n{{ $x->id }}" name="name" value="{{ $x->id ? $x->name : old('name') }}" placeholder="Kantor Koben" required></div><div><label for="r{{ $x->id }}">Radius (10–30 meter)</label><input class="in" id="r{{ $x->id }}" name="radius" type="number" min="10" max="30" value="{{ $x->id ? $x->radius : old('radius', 30) }}" required></div></div>
 <div class="peta" style="height:300px;border-radius:18px;background:var(--b1);z-index:0" aria-label="Peta titik absen"></div><p class="kecil redup">Tekan peta untuk menaruh titik, atau buka halaman ini dari ponsel di lokasi lalu tekan Pakai lokasi saya.</p>
 <div class="dua"><div><label for="la{{ $x->id }}">Latitude</label><input class="in" id="la{{ $x->id }}" name="lat" inputmode="text" value="{{ $x->id ? $x->lat : old('lat') }}" required></div><div><label for="lo{{ $x->id }}">Longitude</label><input class="in" id="lo{{ $x->id }}" name="lng" inputmode="text" value="{{ $x->id ? $x->lng : old('lng') }}" required></div></div>
 <button class="tbl t" type="button" data-lokasi>Pakai lokasi saya</button>
 <fieldset><legend class="lbl">Khusus untuk (kosongkan kalau berlaku untuk semua)</legend><div class="pilih">@forelse($orang as $o)<label><input type="checkbox" name="users[]" value="{{ $o->id }}" @checked($x->id && $x->users->contains($o->id))>{{ $o->name }}</label>@empty<span class="redup kecil">Belum ada kontributor.</span>@endforelse</div></fieldset>
 <div class="baris antara">@if($x->id)<div class="pilih"><label><input type="checkbox" name="active" value="1" @checked($x->active)>Aktif</label></div>@else<span></span>@endif<button class="tbl b">Simpan titik</button></div></form></details>
@endforeach</div>
@endsection
@push('skrip')<script src="/vendor/leaflet/leaflet.js"></script><script src="/peta.js?v={{ @filemtime(public_path('peta.js')) }}"></script>@endpush
