<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticlePhoto;
use App\Models\Edition;
use App\Support\Img;
use App\Support\Notify;
use App\Support\Performa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class NaskahController extends Controller
{
    private function milik(Request $r, Article $a): void { abort_unless($a->user_id === $r->user()->id, 403); }

    public function index(Request $r)
    {
        $q = $r->user()->articles()->with('rubric', 'edition')->where(fn ($w) => $w->where('title', '!=', '')->orWhereNotNull('body'))->orderByRaw('cut_at is null')->latest('updated_at');
        if (isset(Article::STATUS[$r->status])) $q->where('status', $r->status);

        return view('naskah.index', ['daftar' => $q->paginate(20)->withQueryString(), 'p' => Performa::hitung($r->user(), now()->format('Y-m')), 'edisi' => Edition::current()]);
    }

    public function baru(Request $r)
    {
        $u = $r->user();
        abort_if($u->rubrics()->where('active', true)->doesntExist(), 422, 'Admin belum memberi rubrik ke akunmu.');
        // Pakai lagi draf yang masih kosong supaya tidak menumpuk.
        $a = $u->articles()->where('status', 'draf')->where('title', '')->whereNull('body')->doesntHave('photos')->first()
            ?? $u->articles()->create(['rubric_id' => $u->rubrics()->where('active', true)->value('rubrics.id'), 'status' => 'draf']);

        return redirect('/naskah/'.$a->id);
    }

    public function buka(Request $r, Article $a)
    {
        $this->milik($r, $a);
        $a->load('photos', 'events.user', 'edition');

        return view($a->editable() ? 'naskah.tulis' : ($a->cut_at ? 'naskah.potong' : 'naskah.lihat'), [
            'a' => $a, 'edisi' => Edition::current(),
            'rubrik' => $r->user()->rubrics()->where(fn ($q) => $q->where('active', true)->orWhere('rubrics.id', $a->rubric_id))->get(),
        ]);
    }

    /** Naskah yang sudah disetujui hanya bisa diubah isinya, dan hanya saat layouter minta dipotong. */
    public function dipotong(Request $r, Article $a)
    {
        $this->milik($r, $a);
        $isi = str_replace("\r\n", "\n", (string) $r->validate(['body' => 'required|string|max:60000'])['body']);
        $a->cekPotong($isi);
        $a->update(['body' => $isi, 'content_changed_at' => now()]);
        $a->catatPotong($r->user());

        return redirect('/naskah')->with('ok', 'Naskah sudah dipotong. Layouter diberi tahu.');
    }

    private function isi(Request $r, Article $a): array
    {
        $d = $r->validate(['title' => 'nullable|string|max:200', 'body' => 'nullable|string|max:60000', 'source' => 'nullable|string|max:200', 'note' => 'nullable|string|max:1000', 'rubric_id' => 'required|integer']);
        abort_unless($d['rubric_id'] == $a->rubric_id || $r->user()->rubrics()->where('active', true)->whereKey($d['rubric_id'])->exists(), 422, 'Rubrik itu bukan bagianmu.');
        $d['title'] = trim((string) ($d['title'] ?? ''));

        return $d;
    }

    /** Simpan otomatis dan simpan manual. */
    public function simpan(Request $r, Article $a)
    {
        $this->milik($r, $a);
        abort_unless($a->editable(), 409, 'Naskah ini sudah terkirim dan terkunci.');
        $a->update($this->isi($r, $a));

        return $r->expectsJson() ? response()->json(['ok' => true, 'jam' => now()->format('H.i')]) : back()->with('ok', 'Draf tersimpan.');
    }

    public function kirim(Request $r, Article $a)
    {
        $this->milik($r, $a);
        abort_unless($a->editable(), 409, 'Naskah ini sudah terkirim.');
        $a->update($this->isi($r, $a));
        abort_if($a->title === '' || trim((string) $a->body) === '', 422, 'Judul dan isi naskah wajib diisi.');
        $e = Edition::current();
        abort_unless($e, 422, 'Belum ada edisi yang dibuka. Naskahmu tetap tersimpan sebagai draf.');

        DB::transaction(function () use ($a, $e, $r) {
            $ulang = $a->status === 'revisi';
            if (! $a->first_submitted_at) {
                $bulan = now()->format('Y-m');
                $t = $r->user()->target($bulan);
                // Kiriman setelah target terpenuhi otomatis menjadi cadangan.
                $a->reserve = $t->amount > 0 && $r->user()->articles()->counted($bulan)->count() >= $t->amount;
                $a->first_submitted_at = now();
            }
            // Hasil revisi tetap di tempat yang sudah dipilih editor, kecuali rubriknya diganti.
            $rb = $a->rubric()->first();
            if ($a->page && ($a->page < $rb->page_from || $a->page > $rb->page_to)) $a->fill(['page' => null, 'position' => null]);
            $a->fill(['status' => 'terkirim', 'edition_id' => $e->id, 'late' => $e->deadline->isPast(), 'submitted_at' => now(), 'content_changed_at' => now()])->save();
            $a->versions()->create(['user_id' => $r->user()->id, 'kind' => 'kirim', 'title' => $a->title, 'body' => $a->body]);
            $a->log($ulang ? 'Mengirim hasil revisi' : 'Mengirim naskah', $a->note);
        });
        Notify::peran('editor', count($a->versions()->get()) > 1 ? 'Hasil revisi masuk' : 'Naskah baru masuk', $a->title.'. '.$a->rubric->name.', dari '.$r->user()->name.'.', '/editor/'.$a->id);

        return redirect('/naskah')->with('ok', 'Naskah terkirim ke editor'.($a->reserve ? ' sebagai cadangan.' : '.'));
    }

    public function hapus(Request $r, Article $a)
    {
        $this->milik($r, $a);
        abort_unless($a->status === 'draf' && ! $a->first_submitted_at, 409, 'Hanya draf yang belum pernah dikirim yang bisa dihapus.');
        foreach ($a->photos as $p) Storage::delete(array_filter([$p->path, $p->thumb]));
        $a->delete();

        return redirect('/naskah')->with('ok', 'Draf dihapus.');
    }

    // Foto

    public function unggah(Request $r, Article $a)
    {
        $this->milik($r, $a);
        // Aplikasi Android mengulang unggahan saat jaringan putus. Kunci yang sama berarti foto yang sama.
        $kunci = Str::isUuid($r->kunci) ? $r->kunci : null;
        if ($kunci && $ada = $a->photos()->where('client_key', $kunci)->first()) return view('naskah._foto', ['p' => $ada, 'ubah' => true]);
        abort_unless($a->editable(), 409, 'Naskah ini sudah terkunci.');
        $r->validate(['foto' => 'required|file|mimetypes:image/jpeg,image/png|max:15360'], ['foto.mimetypes' => 'Foto harus JPG atau PNG.', 'foto.max' => 'Ukuran foto paling besar 15 MB.', 'foto.uploaded' => 'Foto gagal diunggah. Ukuran paling besar 15 MB.']);
        abort_if($a->photos()->count() >= 10, 422, 'Paling banyak 10 foto per naskah.');
        $f = $r->file('foto');
        $info = @getimagesize($f->getRealPath());
        abort_unless($info, 422, 'Foto tidak terbaca.');
        $dir = 'naskah/'.$a->id;
        $id = (string) Str::uuid();
        $path = $f->storeAs($dir, $id.($info[2] === IMAGETYPE_PNG ? '.png' : '.jpg'));
        $t = Img::kecilkan(Storage::path($path), 1200);
        if ($t) Storage::put($thumb = "$dir/{$id}_kecil.jpg", $t);
        $p = $a->photos()->create(['client_key' => $kunci, 'path' => $path, 'thumb' => $thumb ?? null, 'name' => mb_substr($f->getClientOriginalName(), 0, 200), 'width' => $info[0], 'height' => $info[1], 'photographer' => $r->user()->name]);

        return view('naskah._foto', ['p' => $p, 'ubah' => true]);
    }

    public function ubahFoto(Request $r, ArticlePhoto $p)
    {
        $this->milik($r, $p->article);
        abort_unless($p->article->editable(), 409, 'Naskah ini sudah terkunci.');
        $p->update($r->validate(['caption' => 'nullable|string|max:500', 'photographer' => 'nullable|string|max:120']));

        return response()->json(['ok' => true]);
    }

    public function hapusFoto(Request $r, ArticlePhoto $p)
    {
        $this->milik($r, $p->article);
        abort_unless($p->article->editable(), 409, 'Naskah ini sudah terkunci.');
        Storage::delete(array_filter([$p->path, $p->thumb]));
        $p->delete();

        return response()->json(['ok' => true]);
    }

    public function lihatFoto(Request $r, ArticlePhoto $p)
    {
        $u = $r->user();
        abort_unless($p->article->user_id === $u->id || ($u->has('editor', 'admin', 'layouter') && $p->article->first_submitted_at), 403);
        $asli = $r->boolean('asli');
        $path = ! $asli && $p->thumb ? $p->thumb : $p->path;
        abort_unless(Storage::exists($path), 404);

        return $asli ? Storage::download($path, $p->name) : Storage::response($path, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    // Link berita

    public function link(Request $r)
    {
        $q = $r->user()->articles()->with('rubric')->whereIn('status', Article::DISETUJUI)->latest('approved_at');

        return view('naskah.link', ['belum' => (clone $q)->whereNull('news_url')->get(), 'sudah' => $q->whereNotNull('news_url')->take(30)->get()]);
    }

    /** Merapikan link supaya satu berita tidak bisa dipakai dua kali. */
    public static function rapikan(string $url): ?string
    {
        $p = parse_url(trim($url));
        if (! $p || ! in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || isset($p['user']) || isset($p['port'])) return null;
        if (! in_array(strtolower($p['host'] ?? ''), ['kobennews.id', 'www.kobennews.id'], true)) return null;
        $path = rtrim($p['path'] ?? '', '/');
        parse_str($p['query'] ?? '', $q);
        if ($path === '') return isset($q['p']) && ctype_digit((string) $q['p']) ? 'https://kobennews.id/?p='.$q['p'] : null;

        return 'https://kobennews.id'.$path.'/';
    }

    private static function terbuka(string $url): bool
    {
        for ($i = 0; $i < 4; $i++) {
            $res = Http::withoutRedirecting()->timeout(12)->withUserAgent('RedaksiKoben/1.0')->get($url);
            if ($res->successful()) return true;
            if (! $res->redirect()) return false;
            $l = $res->header('Location');
            if (str_starts_with($l, '/')) $l = 'https://kobennews.id'.$l;
            if (! in_array(parse_url($l, PHP_URL_HOST), ['kobennews.id', 'www.kobennews.id'], true)) return false;
            $url = $l;
        }

        return false;
    }

    public function simpanLink(Request $r, Article $a)
    {
        $this->milik($r, $a);
        abort_unless($a->approved(), 422, 'Naskah ini belum disetujui editor.');
        $r->validate(['news_url' => 'required|string|max:240']);
        $url = self::rapikan($r->news_url);
        if (! $url) return back()->withInput()->withErrors(['link'.$a->id => 'Link harus halaman berita di kobennews.id.']);
        if (Article::where('news_url', $url)->whereKeyNot($a->id)->exists()) return back()->withInput()->withErrors(['link'.$a->id => 'Link ini sudah dipakai naskah lain.']);
        try {
            $ok = self::terbuka($url);
        } catch (\Throwable $e) {
            report($e);
            $ok = false;
        }
        if (! $ok) return back()->withInput()->withErrors(['link'.$a->id => 'Halaman itu belum bisa dibuka. Pastikan beritanya sudah terbit.']);
        $a->update(['news_url' => $url, 'news_at' => $a->news_at ?? now()]);
        $a->log('Melampirkan link berita', $url);

        return back()->with('ok', 'Link tersimpan. Naskah ini sudah tayang.');
    }
}
