@extends('layouts.app')
@section('judul', 'Koreksi naskah')
@section('sub', $a->user->name.', dikirim '.$a->submitted_at?->translatedFormat('j F, H.i'))
@section('balik', '/editor')
@section('isi')
@php($lain = $a->status === 'diperiksa' && $a->editor_id && $a->editor_id !== auth()->id())
@php($bisa = in_array($a->status, ['diperiksa', 'siap', 'dilayout'], true) && ! $lain)
@if($lain)<div class="pesan baris antara bungkus">Naskah ini sedang diperiksa {{ $a->editor->name }}.<form method="post" action="/editor/{{ $a->id }}/ambil">@csrf<button class="tbl kc" data-tanya="Ambil alih pemeriksaan dari {{ $a->editor->name }}?">Ambil alih</button></form></div>@endif
@if($a->cut_at)<div class="pesan pangkas" id="potong" data-dari="{{ $a->cut_from }}" data-lebih="{{ $a->cut_words }}"><b>Naskah ini perlu dipotong{{ $a->cut_words ? ' sekitar '.$a->cut_words.' kata' : '' }}.</b> <span id="potong-ket" role="status">Menunggu dipotong {{ $a->user->name }}.</span></div>@endif
<form method="post" action="/editor/{{ $a->id }}" id="koreksi" class="kisi lebar-kanan" data-bisa="{{ $bisa ? 1 : 0 }}" data-susunan="{{ $susunan->toJson() }}" data-terisi="{{ $terisi->toJson() }}">@csrf @method('put')
<div class="tumpuk">
 <section class="kartu tumpuk">
  <div class="baris antara bungkus"><div class="tab" role="tablist"><button type="button" role="tab" aria-selected="true" data-tab="t-tulis">Koreksi</button><button type="button" role="tab" aria-selected="false" data-tab="t-beda">Perubahan</button><button type="button" role="tab" aria-selected="false" data-tab="t-asli">Naskah asli</button></div><span class="kecil redup"><span id="kata"></span><span id="tersimpan"></span></span></div>
  <div id="t-tulis" class="tumpuk"><div><label for="title">Judul</label><textarea class="judul-in" id="title" name="title" rows="1" maxlength="200" @readonly(! $bisa)>{{ old('title', $a->title) }}</textarea></div><div><label for="body">Isi</label><div class="sorot"><div class="in" id="sorot" aria-hidden="true"></div><textarea class="in" id="body" name="body" rows="14" lang="id" @readonly(! $bisa)>{{ old('body', $a->body) }}</textarea></div></div>
  @if($bisa)<section class="ejaan" id="ejaan" data-kamus="{{ $kamus->toJson() }}" data-versi="{{ filemtime(public_path('ejaan/aturan.js')) }}" hidden><div class="baris antara bungkus"><h2 id="ejaan-judul" role="status">Memeriksa ejaan…</h2><div class="baris bungkus"><button type="button" class="taut" id="ejaan-batal" hidden>Batalkan</button><button type="button" class="tbl kc" id="ejaan-semua" hidden></button></div></div><div id="ejaan-daftar"></div></section>@endif</div>
  <div id="t-beda" hidden><h2 id="beda-judul" class="teks" style="font-size:24px;line-height:32px;margin-bottom:12px"></h2><div id="beda" class="teks"></div></div>
  <div id="t-asli" hidden><h2 id="asli-judul" style="font-size:24px;line-height:32px;margin-bottom:12px">{{ $asli?->title }}</h2><div id="asli" class="teks">{{ $asli?->body }}</div></div>
 </section>
 @if($a->photos->count())<section class="kartu"><h2 style="margin-bottom:14px">Foto</h2><div class="foto">@foreach($a->photos as $p)@include('naskah._foto')@endforeach</div></section>@endif
</div>
<div class="tumpuk">
 <section class="kartu tumpuk">
  <div class="baris bungkus"><span class="cip {{ $a->status }}">{{ $a->statusText() }}</span>@if($a->reserve)<span class="cip cadangan">Cadangan</span>@endif @if($a->late)<span class="cip">Terlambat</span>@endif</div>
  @if($a->source || $a->note)<div class="kecil">@if($a->source)<b>Narasumber:</b> {{ $a->source }}<br>@endif @if($a->note)<b>Catatan kontributor:</b> {{ $a->note }}@endif</div>@endif
  <div><label for="rubric_id">Rubrik</label><select class="in" id="rubric_id" name="rubric_id" @disabled(! $bisa)>@foreach($rubrik as $r)<option value="{{ $r->id }}" data-dari="{{ $r->page_from }}" data-sampai="{{ $r->page_to }}" @selected($a->rubric_id === $r->id)>{{ $r->name }}, H{{ $r->pages() }}</option>@endforeach</select></div>
  @if($bisa && ! $a->reserve)<div class="tempat"><div><label for="page">Halaman</label><select class="in" id="page" name="page"><option value="{{ $a->pageNo() }}">{{ $a->pageNo() }}</option></select></div><div><label for="position">Posisi</label><select class="in" id="position" name="position"><option value="">Pilih posisi</option>@foreach($susunan[$a->pageNo()] ?? [] as $k => $t)<option value="{{ $k }}" @selected(old('position', $a->position) === $k)>{{ $t }}</option>@endforeach</select></div></div><p class="kecil redup" id="ket-posisi" role="status" hidden></p>@elseif($a->position)<p><b>Posisi:</b> {{ $a->placeText() }}</p>@endif
  @if($bisa && $a->status === 'diperiksa')
  <div><label for="editor_note">Catatan untuk kontributor</label><textarea class="in" id="editor_note" name="editor_note" maxlength="1000" placeholder="Wajib diisi saat minta revisi atau menolak">{{ old('editor_note') }}</textarea></div>
  <button class="tbl b penuh" formaction="/editor/{{ $a->id }}/putuskan" name="aksi" value="setuju">Setujui, kirim ke layouter</button>
  <div class="baris"><button class="tbl k isi" formaction="/editor/{{ $a->id }}/putuskan" name="aksi" value="revisi">Minta revisi</button><button class="tbl m isi" formaction="/editor/{{ $a->id }}/putuskan" name="aksi" value="tolak" data-tanya="Tolak naskah ini? Naskahnya tidak dihitung lagi di performa kontributor.">Tolak</button></div>
  <button class="tbl t penuh">Simpan dulu</button>
  @elseif($bisa && $a->cut_at)<button class="tbl b penuh" formaction="/editor/{{ $a->id }}/dipotong">Selesai dipotong</button><button class="tbl t penuh">Simpan dulu</button><p class="kecil redup">Biasanya {{ $a->user->name }} yang memotong. Kamu bisa memotongnya sendiri kalau perlu cepat.</p>
  @elseif($bisa)<button class="tbl b penuh">Simpan perubahan</button><p class="kecil redup">Layouter diberi tahu kalau paketnya sudah pernah diunduh.</p>@endif
  @if(! in_array($a->status, ['ditolak', 'selesai', 'revisi']) && ! $lain)<button class="taut" form="cad">{{ $a->reserve ? 'Jadikan naskah utama' : 'Simpan sebagai cadangan' }}</button>@endif
  @if($a->approved())<a href="/layout/unduh?naskah={{ $a->id }}{{ $a->edition ? '&edisi='.$a->edition->number : '' }}">Unduh naskah dan foto</a>@endif
 </section>
 @include('partials.riwayat')
</div></form>
<form method="post" action="/editor/{{ $a->id }}/cadangan" id="cad">@csrf</form>
@endsection
@push('skrip')<script src="/koreksi.js?v={{ @filemtime(public_path('koreksi.js')) }}"></script>@endpush
