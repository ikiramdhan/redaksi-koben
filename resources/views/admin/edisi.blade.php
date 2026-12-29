@extends('layouts.app')
@section('judul', 'Edisi')
@section('sub', $e ? 'Edisi '.$e->number.' sedang terbuka' : 'Belum ada edisi yang dibuka')
@section('isi')
<div class="tumpuk" style="max-width:900px">
@if(! $e)<form method="post" action="/admin/edisi" class="kartu tumpuk">@csrf<div><h2>Mulai dari edisi berapa?</h2><p class="redup">Isi nomor edisi cetak yang sedang dikerjakan sekarang. Edisi berikutnya terbuka otomatis setelah layoutnya selesai.</p></div>@include('admin._edisi', ['x' => new App\Models\Edition(['deadline' => now()->isWednesday() && now()->hour < 17 ? now()->setTime(17, 0) : now()->next('Wednesday')->setTime(17, 0)])])<button class="tbl b">Buka edisi</button></form>@endif
@foreach($daftar as $x)<details class="kartu" @if($x->status === 'terbuka') open @endif><summary style="cursor:pointer"><span class="baris antara bungkus" style="display:inline-flex;width:calc(100% - 24px);vertical-align:middle"><b style="font-size:17px">Edisi {{ $x->number }}</b><span class="baris"><span class="redup kecil">{{ $x->weekText() }}, {{ $x->articles_count }} naskah</span><span class="cip {{ $x->status }}">{{ ['terbuka' => 'Terbuka', 'selesai' => 'Selesai', 'menunggu' => 'Menunggu'][$x->status] }}</span></span></span></summary>
<form method="post" action="/admin/edisi/{{ $x->id }}" class="tumpuk" style="margin-top:16px">@csrf @method('put') @include('admin._edisi')<div class="baris bungkus"><button class="tbl b">Simpan</button><a class="tbl t" href="/layout?edisi={{ $x->number }}">Papan layout</a>@if($x->status === 'selesai')<button class="tbl t" form="buka{{ $x->id }}" data-tanya="Buka kembali Edisi {{ $x->number }}? Edisi yang sekarang terbuka menunggu sampai edisi ini selesai.">Buka kembali</button>@endif</div></form>@if($x->status === 'selesai')<form method="post" action="/admin/edisi/{{ $x->id }}/buka" id="buka{{ $x->id }}">@csrf</form>@endif</details>@endforeach
</div>
@endsection
