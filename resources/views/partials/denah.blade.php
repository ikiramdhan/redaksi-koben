@php($isi = $naskah->whereNotNull('position')->keyBy('position'))
@php($rinci = $rinci ?? false)
@php($nm = App\Support\Susunan::nama($susun))
@php($grup = fn ($j) => array_filter($nm, fn ($k) => rtrim($k, '234') === $j, ARRAY_FILTER_USE_KEY))
@php($sisi = max($susun['kiri'], $susun['kanan']))
<div class="denah {{ $status }} {{ $rinci ? 'rinci' : '' }}" @if(! $rinci) aria-hidden="true" @endif>
@foreach([['hl', 2.2], ['second', 1.3], ['sisi', 1.1 + .5 * $sisi], ['bawah', 1]] as [$j, $b])
@if($j === 'sisi' ? $sisi : $susun[$j])<div class="b b-{{ $j }}" style="flex-grow:{{ $b }}">
@foreach($j === 'sisi' ? ['kiri', 'kanan'] : [$j] as $x)@if($susun[$x])<div class="k {{ $j === 'sisi' ? 'tegak' : '' }}">@foreach($grup($x) as $k => $t)<div class="s {{ isset($isi[$k]) ? 'isi-ada' : '' }}">@if($rinci)<b>{{ $t }}</b><span>{{ $isi[$k]->title ?? 'Kosong' }}</span>@endif</div>@endforeach</div>@endif @endforeach
</div>@endif
@endforeach
</div>
