<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Edition;
use App\Support\Kehadiran;
use App\Support\Performa;
use Illuminate\Http\Request;

class BerandaController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        if (! $u->has('kontributor')) return redirect($u->has('admin') ? '/admin' : ($u->has('editor') ? '/editor' : '/layout'));

        return view('beranda', [
            'hari' => Kehadiran::hariIni($u),
            'absen' => $u->attendances()->whereDate('date', today())->where('status', 'hadir')->first(),
            'titik' => Kehadiran::titik($u),
            'p' => Performa::hitung($u, now()->format('Y-m')),
            'edisi' => Edition::current(),
            'naskah' => $u->articles()->with('rubric')->where('title', '!=', '')->latest('updated_at')->take(4)->get(),
            'potong' => $u->articles()->whereNotNull('cut_at')->with('cutter', 'rubric')->get(),
            'revisi' => $u->articles()->where('status', 'revisi')->count(),
            'draf' => $u->articles()->where('status', 'draf')->where('title', '!=', '')->count(),
            'tanpaLink' => $u->articles()->whereIn('status', Article::DISETUJUI)->whereNull('news_url')->count(),
        ]);
    }
}
