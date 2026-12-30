<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Edition;
use App\Models\Rubric;
use App\Support\Berkas;
use App\Support\Edisi;
use App\Support\Notify;
use App\Support\Susunan;
use Illuminate\Http\Request;

class LayoutController extends Controller
{
    private function buka(): Edition
    {
        $e = Edition::current();
        abort_unless($e, 422, 'Belum ada edisi yang dibuka.');

        return $e;
    }

    private function naskah(Edition $e)
    {
        return Article::with('rubric', 'user', 'photos', 'editor')->where('edition_id', $e->id)->whereIn('status', Article::DISETUJUI)->orderBy('approved_at')->get();
    }

    public function index(Request $r)
    {
        $e = $r->filled('edisi') ? Edition::where('number', (int) $r->edisi)->firstOrFail() : Edition::current();
        if (! $e) return view('layout.index', ['e' => null]);
        $semua = $this->naskah($e)->sortBy(fn ($a) => $a->positionNo())->values();
        $utama = $semua->where('reserve', false)->groupBy(fn ($a) => $a->pageNo());
        $baris = $e->pages()->get()->keyBy('page');
        $rubrik = Rubric::orderBy('page_from')->get();
        $hal = [];
        for ($i = 1; $i <= 12; $i++) {
            $n = $utama[$i] ?? collect();
            $st = $baris[$i]->status ?? ($n->isNotEmpty() ? 'siap' : 'kosong');
            if ($st !== 'selesai' && $n->whereNotNull('cut_at')->isNotEmpty()) $st = 'pangkas';
            $hal[$i] = [
                'rubrik' => $rubrik->first(fn ($x) => $x->active && $x->page_from <= $i && $x->page_to >= $i)?->name ?? '–',
                'susun' => Susunan::jumlah($e->id, $i), 'naskah' => $n, 'status' => $st,
            ];
        }

        return view('layout.index', [
            'e' => $e, 'hal' => $hal, 'pilih' => max(1, min(12, (int) ($r->hal ?: 1))), 'cadangan' => $semua->where('reserve', true)->whereIn('status', ['siap']),
            'selesai' => collect($hal)->where('status', 'selesai')->count(), 'aktif' => $e->status === 'terbuka', 'edisiLain' => Edition::orderByDesc('number')->take(20)->get(),
        ]);
    }

    public function halaman(Request $r, int $hal)
    {
        abort_unless($hal >= 1 && $hal <= 12, 404);
        $aksi = $r->validate(['aksi' => 'required|in:mulai,selesai,buka'])['aksi'];
        $e = $this->buka();
        $n = $this->naskah($e)->where('reserve', false)->filter(fn ($a) => $a->pageNo() === $hal);
        $p = $e->pages()->firstOrNew(['page' => $hal]);

        if ($aksi === 'selesai') {
            $p->fill(['status' => 'selesai', 'user_id' => $r->user()->id, 'finished_at' => now()])->save();
        } else {
            $p->fill(['status' => 'dilayout', 'user_id' => $r->user()->id, 'finished_at' => null])->save();
        }
        foreach ($n as $a) {
            $a->update(['status' => $aksi === 'selesai' ? 'selesai' : 'dilayout', 'page' => $hal]);
            $a->log(['mulai' => 'Mulai dilayout di halaman ', 'selesai' => 'Selesai dilayout di halaman ', 'buka' => 'Layout dibuka kembali di halaman '][$aksi].$hal);
        }

        return redirect('/layout?hal='.$hal)->with('ok', 'Halaman '.$hal.['mulai' => ' mulai dilayout.', 'selesai' => ' selesai.', 'buka' => ' dibuka kembali.'][$aksi]);
    }

    /** Layoutnya sudah jadi, tapi ada naskah yang melebihi kolom. Kontributornya datang ke meja layouter dan memotong langsung di InDesign. */
    public function potong(Request $r, int $hal)
    {
        abort_unless($hal >= 1 && $hal <= 12, 404);
        $d = $r->validate(['naskah' => 'required|array', 'naskah.*' => 'integer'], ['naskah.required' => 'Pilih naskah yang melebihi kolom.']);
        $e = $this->buka();
        $p = $e->pages()->firstOrNew(['page' => $hal]);
        abort_if($p->status === 'selesai', 422, 'Halaman '.$hal.' sudah selesai. Buka kembali dulu.');
        $semua = $this->naskah($e)->where('reserve', false)->filter(fn ($a) => $a->pageNo() === $hal);
        $pilih = $semua->whereIn('id', $d['naskah']);
        abort_if($pilih->isEmpty(), 422, 'Naskah itu tidak ada di halaman '.$hal.'.');

        $p->fill(['status' => 'dilayout', 'user_id' => $r->user()->id, 'finished_at' => null])->save();
        foreach ($semua as $a) $a->update(['status' => 'dilayout', 'page' => $hal]);
        foreach ($pilih as $a) {
            $a->update(['cut_at' => now(), 'cut_by' => $r->user()->id]);
            $a->log('Memanggil kontributor untuk memotong');
            $isi = $a->title.', '.$a->placeText().', melebihi kolom.';
            $a->user->active && $a->user->has('kontributor')
                ? Notify::kirim($a->user, 'Naskahmu siap dipotong', $isi.' Datang ke meja '.$r->user()->name.' untuk memotongnya di InDesign.', '/naskah/'.$a->id)
                : Notify::peran('editor', 'Naskah siap dipotong', $isi.' Penulisnya sudah tidak aktif, bantu potong di meja '.$r->user()->name.'.', '/editor/'.$a->id);
        }

        return redirect('/layout?hal='.$hal)->with('ok', 'Halaman '.$hal.' siap potong. '.$pilih->map(fn ($a) => $a->user->name)->unique()->join(', ', ' dan ').' dipanggil ke mejamu.');
    }

    public function beresPotong(Request $r, Article $a)
    {
        $batal = $r->validate(['aksi' => 'required|in:sudah,batal'])['aksi'] === 'batal';
        abort_unless($a->cut_at, 409, 'Naskah ini tidak sedang menunggu dipotong.');
        $a->update(['cut_at' => null, 'cut_by' => null]);
        $a->log($batal ? 'Tidak jadi dipotong' : 'Sudah dipotong di InDesign');
        if ($batal && $a->user->active) Notify::kirim($a->user, 'Naskahmu tidak jadi dipotong', $a->title.' sudah muat. Tidak perlu ke meja layouter.', '/naskah/'.$a->id);

        return redirect('/layout?hal='.$a->pageNo())->with('ok', $batal ? 'Batal dipotong. '.$a->user->name.' diberi tahu.' : 'Dicatat sudah dipotong.');
    }

    public function pindah(Request $r, Article $a)
    {
        $d = $r->validate(['page' => 'required|integer|between:1,12', 'position' => 'nullable|string|max:10']);
        $e = $this->buka();
        abort_unless($a->edition_id === $e->id && in_array($a->status, ['siap', 'dilayout'], true), 409, 'Naskah ini tidak bisa dipindah.');
        $st = $e->pages()->where('page', $d['page'])->value('status');
        abort_if($st === 'selesai', 422, 'Halaman '.$d['page'].' sudah selesai. Buka kembali dulu kalau mau menambah naskah.');
        $cad = $a->reserve;
        $tetap = ! $cad && $a->pageNo() === (int) $d['page'];
        $lama = $a->tempati((int) $d['page'], $d['position'] ?? null);
        $a->update(['reserve' => false, 'status' => $st === 'dilayout' ? 'dilayout' : 'siap']);
        $a->log(($cad ? 'Cadangan dipakai di ' : ($tetap ? 'Ditempatkan di ' : 'Dipindah ke ')).$a->placeText());
        $geser = $lama ? ' '.$lama->title.' sekarang '.($lama->position ? 'di posisi '.$lama->positionText() : 'belum punya posisi').'.' : '';

        return redirect('/layout?hal='.$d['page'])->with('ok', ($cad ? 'Naskah cadangan dipakai di ' : ($tetap ? 'Naskah ditempatkan di ' : 'Naskah dipindah ke ')).$a->placeText().'.'.$geser);
    }

    public function kembalikan(Request $r, Article $a)
    {
        $d = $r->validate(['catatan' => 'required|string|max:1000'], ['catatan.required' => 'Tulis apa yang kurang, supaya editor bisa memperbaikinya.']);
        abort_unless(in_array($a->status, ['siap', 'dilayout'], true), 409, 'Naskah ini tidak bisa dikembalikan.');
        $a->update(['status' => 'diperiksa']);
        $a->log('Mengembalikan ke editor', $d['catatan']);
        $isi = $a->title.'. '.$d['catatan'];
        $a->editor?->active ? Notify::kirim($a->editor, 'Naskah dikembalikan layouter', $isi, '/editor/'.$a->id) : Notify::peran('editor', 'Naskah dikembalikan layouter', $isi, '/editor/'.$a->id);

        return back()->with('ok', 'Naskah dikembalikan ke editor.');
    }

    public function unduh(Request $r)
    {
        $e = $r->filled('edisi') ? Edition::where('number', (int) $r->edisi)->firstOrFail() : Edition::current();
        abort_unless($e, 404);
        $n = $this->naskah($e);
        if ($r->filled('naskah')) $n = $n->where('id', (int) $r->naskah);
        elseif ($r->filled('hal')) $n = $n->where('reserve', false)->filter(fn ($a) => $a->pageNo() === (int) $r->hal);
        else $n = $n->where('reserve', false);
        if ($n->isEmpty()) return back()->with('gagal', 'Belum ada naskah yang bisa diunduh.');
        @set_time_limit(300);
        $f = Berkas::paket($n->sortBy(fn ($a) => $a->pageNo() * 100 + $a->positionNo()));
        if ($r->user()->has('layouter', 'admin')) Article::whereIn('id', $n->pluck('id'))->update(['downloaded_at' => now()]);
        $nama = 'Koben-Edisi-'.$e->number.($r->filled('hal') ? sprintf('-H%02d', $r->hal) : '').($r->filled('naskah') ? '-'.$n->first()->id : '').'.zip';

        return response()->download($f, $nama, ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    public function selesaikan()
    {
        $e = $this->buka();
        $baru = Edisi::selesaikan($e);

        return redirect('/layout')->with('ok', 'Edisi '.$e->number.' selesai. Edisi '.$baru->number.' sudah dibuka.');
    }
}
