@extends('layouts.app')
@section('judul', $a->status === 'revisi' ? 'Revisi naskah' : 'Tulis naskah')
@section('sub')<span id="tersimpan">Tersimpan otomatis</span>@endsection
@section('balik', '/naskah')
@section('isi')
<form method="post" action="/naskah/{{ $a->id }}/kirim" id="tulis" data-id="{{ $a->id }}" data-diubah="{{ $a->updated_at->timestamp }}" class="kisi lebar-kanan">@csrf
<div class="tumpuk">
 @if($a->status === 'revisi')<div class="kartu kuning"><h3>Catatan editor</h3><p>{{ $a->editor_note }}</p></div>@endif
 <section class="kartu tumpuk">
  <div><label for="title">Judul</label><input class="in" id="title" name="title" maxlength="200" value="{{ old('title', $a->title) }}" style="font-weight:700;font-size:17px"></div>
  <div><div class="baris antara"><label for="body">Isi naskah</label><span class="kecil redup" id="kata">0 kata</span></div><textarea class="in" id="body" name="body" rows="16" style="font-size:16px;line-height:27px">{{ old('body', $a->body) }}</textarea></div>
 </section>
 <section class="kartu tumpuk"><div class="baris antara"><h2>Foto</h2><span class="kecil redup"><span id="jumlah-foto">{{ $a->photos->count() }}</span> dari 10</span></div>
  <label class="jatuh" id="jatuh"><input type="file" id="berkas" accept="image/jpeg,image/png" multiple><b>+ Pilih foto<span class="desk-saja"> atau tarik ke sini</span></b><span class="kecil redup">JPG atau PNG, paling besar 15 MB per foto</span></label>
  <div id="proses" class="tumpuk rapat" aria-live="polite"></div>
  <div class="foto" id="foto">@foreach($a->photos as $p)@include('naskah._foto', ['ubah' => true])@endforeach</div>
 </section>
</div>
<div class="tumpuk lekat">
 <section class="kartu tumpuk">
  <fieldset><legend class="lbl">Rubrik</legend><div class="pilih" style="display:grid">@foreach($rubrik as $r)<label><input type="radio" name="rubric_id" value="{{ $r->id }}" @checked(old('rubric_id', $a->rubric_id) == $r->id) required><span class="isi">{{ $r->name }}</span><span class="kecil redup">H{{ $r->pages() }}</span></label>@endforeach</div></fieldset>
  <div><label for="source">Narasumber (opsional)</label><input class="in" id="source" name="source" maxlength="200" value="{{ old('source', $a->source) }}" placeholder="Nama dan jabatan"></div>
  <div><label for="note">Catatan untuk editor (opsional)</label><textarea class="in" id="note" name="note" maxlength="1000">{{ old('note', $a->note) }}</textarea></div>
 </section>
 @if($edisi)<section class="kartu gelap"><div class="kecil">Edisi {{ $edisi->number }}, terisi otomatis</div><h2>{{ $edisi->deadline->isFuture() ? 'Deadline '.$edisi->deadlineText() : $edisi->weekText() }}</h2><p class="kecil">Kirim naskah setiap hari, jangan ditumpuk sampai deadline.</p></section>@endif
 <button class="tbl b penuh" style="min-height:58px;font-size:16px" id="kirim-naskah">{{ $a->status === 'revisi' ? 'Kirim ulang ke editor' : 'Kirim ke editor' }}</button>
 @if(! $a->first_submitted_at)<button type="submit" form="hapus" class="taut merah" data-tanya="Hapus draf ini beserta fotonya?">Hapus draf</button>@endif
</div></form>
<form method="post" action="/naskah/{{ $a->id }}" id="hapus">@csrf @method('delete')</form>
@endsection
@push('skrip')<script src="/tulis.js?v={{ @filemtime(public_path('tulis.js')) }}"></script>@endpush
