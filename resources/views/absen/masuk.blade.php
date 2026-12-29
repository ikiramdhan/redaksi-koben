@extends('layouts.app')
@section('judul', 'Absen masuk')
@section('sub', now()->translatedFormat('l, j F Y'))
@section('balik', '/')
@section('isi')
<div style="max-width:520px" id="absen">
@if($sudah)
 <div class="kartu biru tumpuk"><h2 style="font-size:26px;line-height:32px">Kamu sudah absen hari ini</h2><p>Pukul {{ $sudah->checked_at?->format('H.i') ?? '–' }} di {{ $sudah->location_name ?? 'titik yang dikoreksi admin' }}.</p>@if($sudah->photo)<img src="/absen/{{ $sudah->id }}/foto" alt="Foto absen kamu hari ini" style="border-radius:18px;max-height:320px;object-fit:cover">@endif<a class="tbl p" href="/absensi">Lihat kalender</a></div>
@elseif($titik->isEmpty())
 <div class="kartu kosong">Admin belum mengisi titik absen. Hubungi admin dulu.</div>
@else
 <div class="tumpuk">
  <div class="radar" id="radar"><div class="bulat"><img src="/img/menara.png" alt=""></div><div class="aku" id="aku" hidden></div></div>
  <div class="kartu tumpuk rapat" role="status" aria-live="polite"><h2 id="status">Siap absen</h2><p class="redup" id="ket">Pastikan kamu berada di {{ $titik->pluck('name')->join(', ', ' atau ') }}, lalu tekan tombol di bawah. Lokasi hanya dibaca saat tombol ditekan.</p></div>
  <button class="tbl b penuh" id="cek" style="min-height:58px;font-size:16px">Cek lokasi saya</button>
  <p class="kecil redup desk-saja">Absen hanya bisa lewat ponsel, karena lokasi laptop kurang akurat.</p>
 </div>
 <div class="kamera" id="kamera" role="dialog" aria-modal="true" aria-label="Foto wajah" hidden>
  <div><h2>Foto wajah</h2><p id="kamera-ket">Hadapkan wajah ke kamera, lalu tekan tombol kuning.</p></div>
  <div class="bingkai"><video id="video" autoplay playsinline muted></video><img id="hasil" alt="Hasil foto" hidden></div>
  <button class="rana" id="rana" aria-label="Ambil foto"></button>
  <div class="baris" id="pakai" hidden style="width:min(100%,400px)"><button class="tbl p isi" id="ulang">Ulangi</button><button class="tbl k isi" id="kirim">Kirim absen</button></div>
  <button class="taut" id="batal" style="color:#fff;margin-top:10px">Batal</button>
 </div>
@endif
</div>
@endsection
@push('skrip')<script src="/absen.js?v={{ @filemtime(public_path('absen.js')) }}"></script>@endpush
