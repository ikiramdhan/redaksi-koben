@extends('layouts.app')
@section('judul', 'Rubrik')
@section('sub', 'Pembagian 12 halaman Koben')
@section('isi')
<div class="daftar" style="max-width:900px">
@foreach($daftar->push(new App\Models\Rubric(['active' => true])) as $r)
<form method="post" action="/admin/rubrik{{ $r->id ? '/'.$r->id : '' }}" class="kartu tumpuk rapat">@csrf @if($r->id) @method('put') @else<h2>Tambah rubrik</h2>@endif
<div class="baris bungkus" style="align-items:flex-end"><div class="isi" style="min-width:180px"><label for="n{{ $r->id }}">Nama</label><input class="in" id="n{{ $r->id }}" name="name" value="{{ $r->name }}" required></div><div style="width:92px"><label for="a{{ $r->id }}">Dari hal.</label><input class="in" id="a{{ $r->id }}" name="page_from" type="number" min="1" max="12" value="{{ $r->page_from }}" required></div><div style="width:92px"><label for="b{{ $r->id }}">Sampai</label><input class="in" id="b{{ $r->id }}" name="page_to" type="number" min="1" max="12" value="{{ $r->page_to }}" required></div>@if($r->id)<div class="pilih"><label style="min-height:50px"><input type="checkbox" name="active" value="1" @checked($r->active)>Aktif</label></div>@endif<button class="tbl {{ $r->id ? 't' : 'b' }}">{{ $r->id ? 'Simpan' : 'Tambah' }}</button></div>
@if($r->id)<div class="kecil redup">{{ $r->users->count() ? $r->users->pluck('name')->join(', ') : 'Belum ada kontributor' }}</div>@endif</form>
@endforeach</div>
@endsection
