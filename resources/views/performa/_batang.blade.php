<div class="tumpuk" style="gap:11px">
 <div><div class="baris antara kecil tebal"><span>Naskah</span><span>{{ $p['naskah'] }} dari {{ $p['target'] }}</span></div><div class="batang k"><i style="width:{{ $p['n_naskah'] ?? 0 }}%"></i></div></div>
 <div><div class="baris antara kecil tebal"><span>Link berita</span><span>{{ $p['tayang'] }} dari {{ $p['setuju'] }}</span></div><div class="batang g"><i style="width:{{ $p['n_link'] ?? 0 }}%"></i></div></div>
 <div><div class="baris antara kecil tebal"><span>Hadir</span><span>{{ $p['hadir']['hadir'] }} dari {{ $p['hadir']['dihitung'] }} hari</span></div><div class="batang"><i style="width:{{ $p['n_hadir'] ?? 0 }}%"></i></div></div>
</div>
