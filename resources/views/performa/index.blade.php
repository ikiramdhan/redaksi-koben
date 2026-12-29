@extends('layouts.app')
@section('judul', 'Performa')
@section('sub', $p['terkunci'] ? 'Sudah dikunci admin' : ($p['sementara'] ? 'Nilai sementara, masih bisa berubah' : 'Belum dikunci admin'))
@section('isi')
@include('partials.bulan', ['alamat' => '/performa'])
<div class="kisi k2">
 <section class="kartu biru"><div class="tebal">Nilai {{ Carbon\Carbon::parse($m.'-01')->translatedFormat('F Y') }}</div><div class="besar" style="font-size:76px;line-height:80px;margin:12px 0 14px">{{ App\Support\Performa::angka($p['nilai']) }}</div><span class="cip" style="background:#fff;color:var(--tinta)">{{ $p['kategori'] }}</span></section>
 <section class="kartu"><h2 style="margin-bottom:20px">Rincian</h2>@include('performa._batang')
  <dl class="pisah lega" style="margin-top:24px;padding-top:20px;border-top:1px solid var(--garis)">
   @foreach([['Naskah', $p['n_naskah'], $p['bobot'][0]], ['Link berita', $p['n_link'], $p['bobot'][1]], ['Kehadiran', $p['n_hadir'], $p['bobot'][2]]] as [$t, $n, $b])<div class="baris antara"><dt>{{ $t }}, bobot {{ $b }}%</dt><dd class="tebal angka">{{ $n === null ? 'belum dihitung' : App\Support\Performa::angka($n) }}</dd></div>@endforeach
  </dl></section>
 <section class="kartu"><h2 style="margin-bottom:16px">6 bulan terakhir</h2><div class="graf">@foreach($tren as $t)<div class="{{ $loop->last ? 'kini' : '' }}"><b>{{ $t['n'] === null ? '–' : App\Support\Performa::angka($t['n']) }}</b><i style="height:{{ max(2, ($t['n'] ?? 0) * .78) }}%"></i>{{ $t['b']->translatedFormat('M') }}</div>@endforeach</div></section>
 <section class="kartu"><h2 style="margin-bottom:12px">Catatan bulan ini</h2><div class="pisah lega">
  <div class="baris antara"><span>Izin</span><b>{{ $p['hadir']['izin'] }} hari</b></div><div class="baris antara"><span>Alpha</span><b>{{ $p['hadir']['alpha'] }} hari</b></div>
  @if($p['hadir']['tambahan'])<div class="baris antara"><span>Hadir di hari libur</span><b>{{ $p['hadir']['tambahan'] }} hari</b></div>@endif
  @if($p['cadangan'])<div class="baris antara"><span>Target cadangan</span><b>{{ max(0, $p['naskah'] - $p['target']) }} dari {{ $p['cadangan'] }}</b></div>@endif
  @if($halaman !== null)<div class="baris antara"><span>Halaman selesai dilayout</span><b>{{ $halaman }}</b></div>@endif</div></section>
</div>
@endsection
