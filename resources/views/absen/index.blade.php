@extends('layouts.app')
@section('judul', 'Absensi')
@section('isi')
@include('partials.bulan', ['alamat' => '/absensi'])
<div class="kisi k2"><div class="tumpuk">
 <section class="kartu"><div class="baris antara" style="margin-bottom:16px;text-align:center">@foreach(['hadir' => 'Hadir', 'izin' => 'Izin', 'alpha' => 'Alpha'] as $k => $t)<div class="isi"><div class="besar" style="font-size:34px;line-height:38px">{{ $n[$k] + ($k === 'hadir' ? $n['tambahan'] : 0) }}</div><div class="redup kecil">{{ $t }}</div></div>@endforeach</div>
 <div class="kal">@foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $h)<b>{{ $h }}</b>@endforeach
 @for($i = 1; $i < Carbon\Carbon::parse($m.'-01')->dayOfWeekIso; $i++)<div></div>@endfor
 @foreach($hari as $k => $h)<span class="{{ $h['status'] }} {{ $k === today()->toDateString() ? 'kini' : '' }}" title="{{ App\Support\Kehadiran::NAMA[$h['status']] }}">{{ (int) substr($k, 8) }}</span>@endforeach</div>
 <p class="kecil redup" style="margin-top:14px">Biru hadir, kuning izin, merah alpha.@if($n['menunggu']) {{ $n['menunggu'] }} hari menunggu keputusan.@endif</p></section>
 @if($m === now()->format('Y-m'))<a class="tbl b penuh" href="/absen">Absen hari ini</a>@endif
</div><div class="tumpuk">
 <section class="kartu"><h2 style="margin-bottom:14px">Ajukan izin</h2>
 <form method="post" action="/izin" enctype="multipart/form-data" class="tumpuk">@csrf
  <fieldset><legend class="lbl">Jenis</legend><div class="pilih">@foreach(['izin' => 'Izin', 'sakit' => 'Sakit'] as $k => $t)<label><input type="radio" name="type" value="{{ $k }}" @checked(old('type', 'izin') === $k)>{{ $t }}</label>@endforeach</div></fieldset>
  <div class="dua"><div><label for="dari">Dari</label><input class="in" id="dari" type="date" name="from" value="{{ old('from', today()->toDateString()) }}" min="{{ today()->subDays(2)->toDateString() }}" required></div><div><label for="ke">Sampai</label><input class="in" id="ke" type="date" name="to" value="{{ old('to', today()->toDateString()) }}" min="{{ today()->subDays(2)->toDateString() }}" required></div></div>
  <div><label for="alasan">Alasan</label><textarea class="in" id="alasan" name="reason" maxlength="500" required>{{ old('reason') }}</textarea></div>
  <div><label for="lampiran">Lampiran (opsional)</label><input class="in" id="lampiran" type="file" name="attachment" accept="image/jpeg,image/png,application/pdf"></div>
  <button class="tbl penuh">Kirim pengajuan</button></form></section>
 @if($izin->count())<section class="kartu"><h2 style="margin-bottom:12px">Riwayat izin</h2><div class="pisah">@foreach($izin as $l)<div><div class="baris antara"><b>{{ ucfirst($l->type) }}, {{ $l->range() }}</b><span class="cip {{ $l->status }}">{{ ucfirst($l->status) }}</span></div><div class="kecil redup">{{ $l->reason }}@if($l->decision_note)<br>Admin: {{ $l->decision_note }}@endif</div></div>@endforeach</div></section>@endif
</div></div>
@endsection
