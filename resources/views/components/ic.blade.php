@props(['n'])
@php($d = [
 'rumah' => '<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>', 'naskah' => '<path d="M6 2h8l5 5v15H6z"/><path d="M14 2v6h5M9 13h7M9 17h7"/>',
 'kalender' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 2v5M16 2v5"/>', 'grafik' => '<path d="M5 21V11M12 21V4M19 21v-7"/>',
 'papan' => '<rect x="3" y="3" width="7" height="8" rx="1"/><rect x="14" y="3" width="7" height="8" rx="1"/><rect x="3" y="15" width="7" height="6" rx="1"/><rect x="14" y="15" width="7" height="6" rx="1"/>',
 'orang' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M16 4a4 4 0 0 1 0 8M18 15c3 .6 4 3 4 6"/>', 'titik' => '<path d="M12 22s7-7 7-12a7 7 0 0 0-14 0c0 5 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
 'atur' => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>', 'lonceng' => '<path d="M6 9a6 6 0 0 1 12 0c0 6 2 7 2 8H4c0-1 2-2 2-8M10 21h4"/>',
 'tambah' => '<path d="M12 5v14M5 12h14"/>', 'link' => '<path d="M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1"/>', 'unduh' => '<path d="M12 3v12M7 11l5 5 5-5M4 21h16"/>',
 'jam' => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6"/>', 'balik' => '<path d="M15 5l-7 7 7 7"/>', 'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>', 'keluar' => '<path d="M10 4H4v16h6M15 8l4 4-4 4M19 12H9"/>', 'rubrik' => '<path d="M4 4h16v16H4zM4 9h16M10 9v11"/>',
][$n] ?? '')
<svg {{ $attributes->merge(['class' => 'ic']) }} viewBox="0 0 24 24" aria-hidden="true">{!! $d !!}</svg>
