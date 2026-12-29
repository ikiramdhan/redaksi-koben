@extends('layouts.app')
@section('judul', 'Link berita')
@section('sub', $belum->count() ? $belum->count().' naskah menunggu link' : 'Semua naskah yang disetujui sudah tayang')
@section('galat-sendiri', '1')
@section('isi')
<div class="kisi k2"><div class="tumpuk">
 <p class="redup">Setiap naskah yang disetujui wajib diposting di kobennews.id. Link berita ikut menentukan nilaimu.</p>
 @forelse($belum as $a)<section class="kartu tumpuk"><div><h2>{{ $a->title }}</h2><div class="kecil redup">{{ $a->rubric->name }}, disetujui {{ $a->approved_at?->diffForHumans() }}</div></div>
  <textarea hidden id="final{{ $a->id }}">{{ $a->title."\n\n".$a->body }}</textarea>
  <div class="baris bungkus"><button class="tbl t kc" type="button" data-salin="final{{ $a->id }}">Salin naskah final</button><a class="tbl t kc" href="https://kobennews.id/wp-admin/post-new.php" target="_blank" rel="noopener">Buka kobennews.id</a></div>
  <form method="post" action="/naskah/{{ $a->id }}/link" class="tumpuk rapat">@csrf<div><label for="l{{ $a->id }}">Link berita</label><input class="in" id="l{{ $a->id }}" name="news_url" inputmode="url" placeholder="https://kobennews.id/judul-berita" value="{{ $errors->has('link'.$a->id) ? old('news_url') : '' }}" required>@error('link'.$a->id)<div class="salah" role="alert">{{ $message }}</div>@enderror</div><button class="tbl penuh">Simpan link</button></form></section>
 @empty<div class="kartu kosong">Tidak ada yang perlu dilampirkan.</div>@endforelse
</div><section class="kartu" style="align-self:start"><h2 style="margin-bottom:12px">Sudah tayang</h2><div class="pisah">@forelse($sudah as $a)<div><b>{{ $a->title }}</b><br><a class="kecil" style="overflow-wrap:anywhere" href="{{ $a->news_url }}" target="_blank" rel="noopener">{{ Str::after($a->news_url, 'https://') }}</a></div>@empty<p class="redup">Belum ada.</p>@endforelse</div></section></div>
@endsection
