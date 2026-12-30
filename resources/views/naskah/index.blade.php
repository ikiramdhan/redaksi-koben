@extends('layouts.app')
@section('judul', 'Naskah saya')
@section('sub', $edisi ? 'Edisi '.$edisi->number.', deadline '.$edisi->deadlineText() : 'Belum ada edisi yang dibuka')
@section('aksi')<form method="post" action="/naskah" class="desk-saja">@csrf<button class="tbl"><x-ic n="tambah"/>Tulis naskah</button></form>@endsection
@section('isi')
@php($kurang = max(0, $p['target'] - $p['naskah']))
<div class="tumpuk">
<section class="kartu biru"><div class="tebal">Target {{ now()->translatedFormat('F') }}</div><div style="font-size:32px;line-height:40px;font-weight:800;letter-spacing:-1px">{{ $p['naskah'] }} dari {{ $p['target'] }} naskah</div><div class="batang k" style="margin:10px 0;background:rgba(255,255,255,.28)"><i style="width:{{ $p['n_naskah'] ?? 0 }}%"></i></div><p>@if(! $p['target']) Admin belum mengisi targetmu. @elseif($kurang) Kurang {{ $kurang }} naskah{{ $p['cadangan'] ? ', lalu siapkan '.$p['cadangan'].' cadangan' : '' }}. @elseif($p['cadangan']) Target terpenuhi. Cadangan {{ min($p['cadangan'], $p['naskah'] - $p['target']) }} dari {{ $p['cadangan'] }}. @else Target terpenuhi. @endif</p></section>
<form class="tak-cetak"><label for="st" class="kecil">Status</label><select class="in" id="st" name="status" style="max-width:240px" onchange="this.form.submit()"><option value="">Semua status</option>@foreach(App\Models\Article::STATUS as $k => $t)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $t }}</option>@endforeach</select></form>
<div class="daftar hp-saja">@forelse($daftar as $a)@include('naskah._kartu')@empty<div class="kartu kosong">Tidak ada naskah di sini.</div>@endforelse</div>
<section class="kartu desk-saja"><table><thead><tr><th>Judul</th><th>Rubrik</th><th>Edisi</th><th>Dikirim</th><th>Status</th><th>Link berita</th></tr></thead><tbody>
@forelse($daftar as $a)<tr><td><a href="/naskah/{{ $a->id }}">{{ $a->title ?: 'Tanpa judul' }}</a>@if($a->reserve) <span class="cip cadangan">Cadangan</span>@endif</td><td>{{ $a->rubric?->name }}, H{{ $a->pageNo() }}</td><td>{{ $a->edition?->number ?? '–' }}</td><td>{{ $a->first_submitted_at?->translatedFormat('j M') ?? 'Belum dikirim' }}</td><td>@if($a->cut_at)<span class="cip pangkas">Perlu dipotong</span>@else<span class="cip {{ $a->status }}">{{ $a->statusText() }}</span>@endif</td><td>@if($a->news_url)<a href="{{ $a->news_url }}" target="_blank" rel="noopener">Sudah tayang</a>@elseif($a->approved())<a href="/link-berita" class="merah">Lampirkan link</a>@else<span class="redup">–</span>@endif</td></tr>@empty<tr><td colspan="6" class="kosong">Tidak ada naskah di sini.</td></tr>@endforelse</tbody></table></section>
{{ $daftar->links('partials.halaman') }}
</div>
@endsection
