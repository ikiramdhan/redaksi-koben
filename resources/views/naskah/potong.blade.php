@extends('layouts.app')
@section('judul', 'Potong naskah')
@section('sub', $a->rubric->name.', '.$a->placeText().($a->edition ? ', Edisi '.$a->edition->number : ''))
@section('balik', '/naskah')
@section('isi')
<form method="post" action="/naskah/{{ $a->id }}/dipotong" id="potong" class="kisi lebar-kanan" data-dari="{{ $a->cut_from }}" data-lebih="{{ $a->cut_words }}" data-kunci="potong-{{ $a->id }}-{{ $a->cut_at->timestamp }}">@csrf
<div class="tumpuk">
 <div class="pesan pangkas" style="margin:0"><b>Naskahmu perlu dipotong{{ $a->cut_words ? ' sekitar '.$a->cut_words.' kata' : '' }}.</b> Di layout, isinya melebihi kolom.</div>
 <section class="kartu tumpuk"><h2>{{ $a->title }}</h2><div><label for="body">Isi</label><textarea class="in" id="body" name="body" rows="14" lang="id" required>{{ old('body', $a->body) }}</textarea></div></section>
</div>
<div class="tumpuk"><section class="kartu tumpuk"><div role="status"><div style="font-size:26px;line-height:34px;font-weight:800;letter-spacing:-.5px" id="kini"></div><div class="redup" id="ket"></div></div><div class="batang k"><i id="maju" style="width:0"></i></div>
 <button class="tbl b penuh" id="selesai">Selesai dipotong</button><button type="button" class="taut" id="ulang">Kembalikan ke semula</button><p class="kecil redup">Yang bisa diubah hanya isinya. Layouter dan editor diberi tahu setelah kamu selesai.</p></section></div>
</form><script type="application/json" id="awal">@json($a->body)</script>
@endsection
@push('skrip')<script src="/potong.js?v={{ @filemtime(public_path('potong.js')) }}"></script>@endpush
