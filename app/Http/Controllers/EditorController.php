<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Edition;
use App\Models\Rubric;
use App\Models\User;
use App\Support\Notify;
use App\Support\Susunan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditorController extends Controller
{
    public function index(Request $r)
    {
        $q = Article::with('user', 'rubric', 'editor', 'edition')->whereNotNull('first_submitted_at');
        $st = $r->status ?? 'antre';
        if ($st === 'antre') $q->where(fn ($w) => $w->whereIn('status', ['terkirim', 'diperiksa'])->orWhereNotNull('cut_at'));
        elseif ($st === 'potong') $q->whereNotNull('cut_at');
        elseif ($st === 'cadangan') $q->where('reserve', true)->whereNotIn('status', ['selesai', 'ditolak']);
        elseif (isset(Article::STATUS[$st])) $q->where('status', $st);
        if ($r->filled('rubrik')) $q->where('rubric_id', (int) $r->rubrik);
        if ($r->filled('kontributor')) $q->where('user_id', (int) $r->kontributor);
        if ($r->filled('edisi')) $q->where('edition_id', (int) $r->edisi);

        return view('editor.index', [
            'daftar' => $q->orderByRaw('cut_at is null')->orderByRaw("case status when 'terkirim' then 0 when 'diperiksa' then 1 else 2 end")->orderByDesc('submitted_at')->paginate(30)->withQueryString(),
            'st' => $st, 'edisi' => Edition::current(), 'semuaEdisi' => Edition::orderByDesc('number')->take(30)->get(),
            'rubrik' => Rubric::orderBy('page_from')->get(), 'orang' => User::whereJsonContains('roles', 'kontributor')->orderBy('name')->get(),
        ]);
    }

    public function buka(Request $r, Article $a)
    {
        abort_unless($a->first_submitted_at, 404);
        // Naskah yang dibuka langsung diambil, supaya tidak dikerjakan dua orang.
        if ($a->status === 'terkirim') {
            $a->update(['status' => 'diperiksa', 'editor_id' => $r->user()->id]);
            $a->log('Mulai memeriksa');
        }
        $a->load('photos', 'events.user', 'versions', 'user', 'rubric', 'editor', 'edition');

        return view('editor.buka', ['a' => $a, 'susunan' => collect(range(1, 12))->mapWithKeys(fn ($h) => [$h => Susunan::posisi($a->edition_id, $h)]), 'terisi' => Article::terisi($a->edition_id, $a->id)->map(fn ($n) => $n->pluck('title', 'position')), 'asli' => $a->original(), 'kamus' => DB::table('kamus')->orderBy('kata')->pluck('kata'), 'rubrik' => Rubric::where('active', true)->orWhere('id', $a->rubric_id)->orderBy('page_from')->get()]);
    }

    public function ambil(Request $r, Article $a)
    {
        abort_unless($a->status === 'diperiksa', 409, 'Naskah ini tidak sedang diperiksa.');
        $a->update(['editor_id' => $r->user()->id]);
        $a->log('Mengambil alih pemeriksaan');

        return back()->with('ok', 'Naskah ini sekarang kamu yang periksa.');
    }

    private function tulis(Request $r, Article $a): bool
    {
        abort_if(in_array($a->status, ['revisi', 'ditolak', 'selesai', 'draf'], true), 409, 'Naskah ini sedang tidak bisa dikoreksi.');
        abort_if($a->status === 'diperiksa' && $a->editor_id && $a->editor_id !== $r->user()->id, 409, 'Naskah ini sedang diperiksa '.$a->editor?->name.'.');
        $d = $r->validate(['title' => 'required|string|max:200', 'body' => 'required|string|max:60000', 'rubric_id' => 'required|exists:rubrics,id']);
        // Simpan otomatis tidak mengirim halaman dan posisi, jadi keduanya hanya diubah kalau ada di kiriman.
        $tempat = $r->validate(['page' => 'nullable|integer|between:1,12', 'position' => 'nullable|string|max:10']);
        $d['body'] = str_replace("\r\n", "\n", $d['body']);
        $a->fill($d);
        $isi = $a->isDirty('title') || str_replace("\r\n", "\n", (string) $a->getOriginal('body')) !== $d['body'];
        if ($a->isDirty('rubric_id')) { $a->page = $a->position = null; $a->log('Memindahkan ke rubrik '.Rubric::find($d['rubric_id'])->name); }
        if ($isi) $a->content_changed_at = now();
        $a->save();
        if ($r->has('position') && ! $a->reserve) {
            $rb = Rubric::find($a->rubric_id);
            $hal = (int) ($tempat['page'] ?? 0);
            if ($hal !== $a->page && ($hal < $rb->page_from || $hal > $rb->page_to)) $hal = $a->page ?: $rb->page_from;
            if ($tempat['position'] && ! isset(Susunan::posisi($a->edition_id, $hal)[$tempat['position']])) throw ValidationException::withMessages(['position' => 'Susunan halaman '.$hal.' sudah berubah. Pilih posisinya lagi.']);
            if ($hal !== $a->setRelation('rubric', $rb)->pageNo() || $tempat['position'] !== $a->position) {
                $a->tempati($hal, $tempat['position']);
                $a->log('Menempatkan di '.$a->placeText());
            }
        }

        return $isi;
    }

    public function simpan(Request $r, Article $a)
    {
        $berubah = $this->tulis($r, $a);
        if ($berubah && $a->approved()) {
            $a->versions()->create(['user_id' => $r->user()->id, 'kind' => 'koreksi', 'title' => $a->title, 'body' => $a->body]);
            $a->log('Mengubah naskah setelah disetujui');
            if ($a->downloaded_at) Notify::peran('layouter', 'Ada versi baru naskah', $a->title.' berubah setelah paketnya diunduh. Unduh ulang sebelum melayout.', '/layout?hal='.$a->pageNo(), $r->user()->id);
        }

        return $r->expectsJson() ? response()->json(['ok' => true, 'jam' => now()->format('H.i')]) : back()->with('ok', 'Koreksi tersimpan.');
    }

    public function dipotong(Request $r, Article $a)
    {
        abort_unless($a->cut_at, 409, 'Naskah ini tidak sedang menunggu dipotong.');
        [$dari, $minta] = [$a->cut_from, User::find($a->cut_by)];
        $baru = Article::countWords($r->input('body'));
        if ($baru >= $dari) throw ValidationException::withMessages(['body' => 'Naskahnya belum lebih pendek. Potong dulu, atau minta layouter membatalkan permintaannya.']);
        $this->tulis($r, $a);
        $a->versions()->create(['user_id' => $r->user()->id, 'kind' => 'koreksi', 'title' => $a->title, 'body' => $a->body]);
        $a->update(['cut_at' => null, 'cut_words' => null, 'cut_from' => null, 'cut_by' => null]);
        $a->log('Memotong naskah', 'Dari '.$dari.' menjadi '.$baru.' kata');
        $isi = $a->title.' sekarang '.$baru.' kata, berkurang '.($dari - $baru).'. Unduh ulang paketnya.';
        $url = '/layout?hal='.$a->pageNo();
        $minta?->active ? Notify::kirim($minta, 'Naskah sudah dipotong', $isi, $url) : Notify::peran('layouter', 'Naskah sudah dipotong', $isi, $url, $r->user()->id);

        return redirect('/editor')->with('ok', 'Naskah sudah dipotong. Layouter diberi tahu.');
    }

    public function putuskan(Request $r, Article $a)
    {
        $d = $r->validate(['aksi' => 'required|in:setuju,revisi,tolak', 'editor_note' => 'required_unless:aksi,setuju|nullable|string|max:1000'], ['editor_note.required_unless' => 'Tulis catatannya dulu, supaya kontributor tahu apa yang harus diperbaiki.']);
        abort_unless($a->status === 'diperiksa', 409, 'Naskah ini sudah diputuskan.');
        $this->tulis($r, $a);
        $u = $a->user;
        $catatan = $d['editor_note'] ?? null;

        if ($d['aksi'] === 'setuju') {
            $a->versions()->create(['user_id' => $r->user()->id, 'kind' => 'koreksi', 'title' => $a->title, 'body' => $a->body]);
            $a->update(['status' => 'siap', 'approved_at' => $a->approved_at ?? now(), 'editor_note' => $catatan]);
            $a->log('Menyetujui naskah', $catatan);
            Notify::kirim($u, 'Naskah disetujui', $a->title.'. Posting di kobennews.id, lalu lampirkan linknya.', '/link-berita');
            Notify::peran('layouter', 'Naskah siap layout', $a->title.'. '.$a->rubric->name.', '.$a->placeText().'.', '/layout?hal='.$a->pageNo(), $u->id);
        } elseif ($d['aksi'] === 'revisi') {
            $a->update(['status' => 'revisi', 'editor_note' => $catatan]);
            $a->log('Meminta revisi', $catatan);
            Notify::kirim($u, 'Naskah perlu revisi', $a->title.'. '.$catatan, '/naskah/'.$a->id);
        } else {
            $utama = ! $a->reserve;
            $a->update(['status' => 'ditolak', 'editor_note' => $catatan]);
            $a->log('Menolak naskah', $catatan);
            if ($utama) $this->naikkanCadangan($a);
            Notify::kirim($u, 'Naskah ditolak', $a->title.'. '.$catatan, '/naskah/'.$a->id);
        }

        return redirect('/editor')->with('ok', ['setuju' => 'Naskah disetujui dan masuk ke papan layout.', 'revisi' => 'Permintaan revisi terkirim.', 'tolak' => 'Naskah ditolak.'][$d['aksi']]);
    }

    /** Cadangan tertua kontributor itu menggantikan naskah utama yang ditolak pada bulan yang sama. */
    private function naikkanCadangan(Article $a): void
    {
        $c = Article::where('user_id', $a->user_id)->counted($a->first_submitted_at->format('Y-m'))->where('reserve', true)->orderBy('first_submitted_at')->first();
        if ($c) { $c->update(['reserve' => false]); $c->log('Naik menjadi naskah utama'); }
    }

    public function cadangan(Request $r, Article $a)
    {
        abort_if(in_array($a->status, ['ditolak', 'selesai', 'draf'], true), 409, 'Naskah ini tidak bisa diubah lagi.');
        $a->update(['reserve' => ! $a->reserve, 'position' => null]);
        $a->log($a->reserve ? 'Menjadikan cadangan' : 'Menjadikan naskah utama');

        return back()->with('ok', $a->reserve ? 'Naskah disimpan sebagai cadangan.' : 'Naskah menjadi naskah utama.');
    }

    /** Nama orang, tempat, atau istilah yang memang benar, supaya tidak ditandai lagi oleh pemeriksa ejaan. */
    public function tambahKamus(Request $r)
    {
        $kata = mb_strtolower($r->validate(['kata' => ['required', 'string', 'max:60', "regex:/^\\p{L}+(?:['’-]\\p{L}+)*$/u"]])['kata']);
        DB::table('kamus')->insertOrIgnore(['kata' => $kata, 'user_id' => $r->user()->id, 'created_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
