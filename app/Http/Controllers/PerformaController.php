<?php

namespace App\Http\Controllers;

use App\Models\EditionPage;
use App\Support\Performa;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class PerformaController extends Controller
{
    public function index(Request $r)
    {
        $m = AbsenController::bulan($r);
        $a = CarbonImmutable::parse($m.'-01');
        $tren = [];
        for ($i = 5; $i >= 0; $i--) {
            $b = $a->subMonths($i);
            $tren[] = ['b' => $b, 'n' => $b->endOfMonth() < $r->user()->start_date ? null : Performa::hitung($r->user(), $b->format('Y-m'))['nilai']];
        }

        return view('performa.index', [
            'm' => $m, 'p' => Performa::hitung($r->user(), $m), 'tren' => $tren,
            'halaman' => $r->user()->has('layouter') ? EditionPage::where('user_id', $r->user()->id)->where('status', 'selesai')->whereBetween('finished_at', [$a, $a->endOfMonth()])->count() : null,
        ]);
    }
}
