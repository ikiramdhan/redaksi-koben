@extends('layouts.app')
@section('judul', 'Antrean naskah')
@section('sub', $edisi ? 'Edisi '.$edisi->number.', '.($edisi->deadline->isFuture() ? 'deadline '.$edisi->deadlineText() : $edisi->weekText()) : 'Belum ada edisi yang dibuka')
@section('isi')
<div class="tumpuk">
<form class="kartu dua"><div><label for="fs">Status</label><select class="in" id="fs" name="status" onchange="this.form.submit()"><option value="antre">Perlu diperiksa</option><option value="cadangan" @selected($st === 'cadangan')>Cadangan</option><option value="semua" @selected($st === 'semua')>Semua</option>@foreach(collect(App\Models\Article::STATUS)->except('draf') as $k => $t)<option value="{{ $k }}" @selected($st === $k)>{{ $t }}</option>@endforeach</select></div>
<div><label for="fr">Rubrik</label><select class="in" id="fr" name="rubrik" onchange="this.form.submit()"><option value="">Semua rubrik</option>@foreach($rubrik as $r)<option value="{{ $r->id }}" @selected(request('rubrik') == $r->id)>{{ $r->name }}</option>@endforeach</select></div>
<div><label for="fk">Kontributor</label><select class="in" id="fk" name="kontributor" onchange="this.form.submit()"><option value="">Semua orang</option>@foreach($orang as $o)<option value="{{ $o->id }}" @selected(request('kontributor') == $o->id)>{{ $o->name }}</option>@endforeach</select></div>
<div><label for="fe">Edisi</label><select class="in" id="fe" name="edisi" onchange="this.form.submit()"><option value="">Semua edisi</option>@foreach($semuaEdisi as $x)<option value="{{ $x->id }}" @selected(request('edisi') == $x->id)>Edisi {{ $x->number }}</option>@endforeach</select></div></form>
<div class="daftar">@forelse($daftar as $a)<a class="kartu baris" href="/editor/{{ $a->id }}"><span class="hal">H{{ $a->pageNo() }}</span><div class="isi"><h3>{{ $a->title }}</h3><div class="kecil redup">{{ $a->user->name }}, {{ $a->rubric->name }}, {{ $a->submitted_at?->translatedFormat('j M H.i') }}@if($a->status === 'diperiksa' && $a->editor), diperiksa {{ $a->editor->name }}@endif</div></div><div class="baris bungkus" style="justify-content:flex-end;gap:6px">@if($a->late)<span class="cip">Terlambat</span>@endif @if($a->reserve)<span class="cip cadangan">Cadangan</span>@endif<span class="cip {{ $a->status }}">{{ $a->statusText() }}</span></div></a>@empty<div class="kartu kosong">{{ $st === 'antre' ? 'Tidak ada naskah yang menunggu. Kamu diberi tahu saat ada yang masuk.' : 'Tidak ada naskah di sini.' }}</div>@endforelse</div>
{{ $daftar->links('partials.halaman') }}
</div>
@endsection
