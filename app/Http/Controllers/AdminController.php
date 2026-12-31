<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Edition;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\Location;
use App\Models\MonthlyScore;
use App\Models\Rubric;
use App\Models\Target;
use App\Models\User;
use App\Support\Berkas;
use App\Support\Kehadiran;
use App\Support\Notify;
use App\Support\Pengingat;
use App\Support\Performa;
use App\Support\Setelan;
use App\Support\Susunan;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    private function kontributor(string $m)
    {
        return User::with('rubrics')->whereJsonContains('roles', 'kontributor')->where('active', true)->where('start_date', '<=', CarbonImmutable::parse($m.'-01')->endOfMonth())->orderBy('name')->get();
    }

    /** Semua yang ikut absen: kontributor dan layouter. */
    private function tim(string $m)
    {
        return User::with('rubrics')->where(function ($q) { foreach (User::ABSEN as $p) $q->orWhereJsonContains('roles', $p); })->where('active', true)->where('start_date', '<=', CarbonImmutable::parse($m.'-01')->endOfMonth())->orderBy('name')->get();
    }

    /** Layouter yang tidak merangkap kontributor. Mereka direkap kehadirannya saja, tanpa nilai naskah. */
    private function layouter(string $m)
    {
        return $this->tim($m)->reject(fn ($u) => $u->has('kontributor'))->values();
    }

    public function index()
    {
        $m = now()->format('Y-m');
        $orang = $this->kontributor($m)->map(fn ($u) => ['u' => $u, 'p' => Performa::hitung($u, $m)]);
        $e = Edition::current();
        $bulan = Article::counted($m);

        return view('admin.index', [
            'orang' => $orang->sortByDesc(fn ($x) => $x['p']['nilai'] ?? -1)->values(), 'e' => $e, 'belum' => $e ? Pengingat::belumKirim($e) : collect(),
            'hariIni' => $this->tim($m)->map(fn ($u) => ['u' => $u, 'h' => Kehadiran::hariIni($u)]),
            'status' => (clone $bulan)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'rubrik' => Rubric::orderBy('page_from')->get()->map(fn ($r) => ['nama' => $r->name, 'n' => (clone $bulan)->where('rubric_id', $r->id)->count()]),
            'izin' => Leave::with('user')->where('status', 'menunggu')->orderBy('from')->get(),
            'tanpaLink' => Article::with('user')->whereIn('status', Article::DISETUJUI)->whereNull('news_url')->where('approved_at', '<', now()->subDay())->orderBy('approved_at')->take(8)->get(),
        ]);
    }

    public function ingatkan()
    {
        $e = Edition::current();
        abort_unless($e, 422, 'Belum ada edisi yang dibuka.');
        $b = Pengingat::belumKirim($e);
        foreach ($b as $u) Notify::kirim($u, 'Jangan lupa kirim naskah', 'Deadline Edisi '.$e->number.': '.$e->deadline->translatedFormat('l, j F, H.i').'.', '/naskah');

        return back()->with('ok', $b->isEmpty() ? 'Semua kontributor sudah mengirim naskah.' : 'Pengingat terkirim ke '.$b->count().' orang.');
    }

    // Akun

    public function akun() { return view('admin.akun', ['daftar' => User::with('rubrics')->orderByDesc('active')->orderBy('name')->get()]); }

    public function formAkun(?User $u = null)
    {
        return view('admin.akun-form', ['u' => $u ?? new User(['roles' => ['kontributor'], 'work_days' => [1, 2, 3, 4, 5], 'start_date' => today(), 'active' => true]), 'rubrik' => Rubric::where('active', true)->orderBy('page_from')->get(), 'tg' => $u?->exists ? $u->target(now()->format('Y-m')) : new Target(['amount' => 8, 'reserve' => 2])]);
    }

    public function simpanAkun(Request $r, ?User $u = null)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($u?->id)],
            'roles' => 'required|array|min:1', 'roles.*' => 'in:kontributor,editor,layouter,admin', 'work_days' => 'nullable|array', 'work_days.*' => 'integer|between:1,7',
            'start_date' => 'required|date', 'rubrics' => 'nullable|array', 'rubrics.*' => 'exists:rubrics,id', 'amount' => 'nullable|integer|between:0,200', 'reserve' => 'nullable|integer|between:0,100',
        ], ['roles.required' => 'Pilih paling sedikit satu peran.', 'email.unique' => 'Email itu sudah dipakai akun lain.']);
        $isi = ['name' => $d['name'], 'email' => mb_strtolower($d['email']), 'roles' => array_values($d['roles']), 'work_days' => array_map('intval', $d['work_days'] ?? []), 'start_date' => $d['start_date'], 'active' => $r->boolean('active'), 'android_only' => $r->boolean('android_only')];
        $baru = ! $u?->exists;
        if (! $baru && $u->id === $r->user()->id && (! $isi['active'] || ! in_array('admin', $isi['roles'], true))) abort(422, 'Kamu tidak bisa mencabut peran admin atau menonaktifkan akunmu sendiri.');
        DB::transaction(function () use (&$u, $isi, $d, $baru) {
            $lama = $baru ? null : $u->only('name', 'email', 'roles', 'work_days', 'active');
            if ($baru) $u = User::create($isi + ['active' => true]); else $u->update($isi);
            $u->rubrics()->sync($d['rubrics'] ?? []);
            $bulan = now()->format('Y-m');
            $t = $u->target($bulan);
            if ($baru || $t->amount != ($d['amount'] ?? 0) || $t->reserve != ($d['reserve'] ?? 0)) Target::updateOrCreate(['user_id' => $u->id, 'month' => $bulan], ['amount' => $d['amount'] ?? 0, 'reserve' => $d['reserve'] ?? 0]);
            AuditLog::catat($baru ? 'Membuat akun '.$u->name : 'Mengubah akun '.$u->name, $lama, $isi);
        });
        if (! $baru) return redirect('/admin/akun')->with('ok', 'Akun '.$u->name.' tersimpan.');

        return $this->bagikanSandi($u, 'Akun '.$u->name.' dibuat.');
    }

    public function tautan(User $u) { return $this->bagikanSandi($u, 'Tautan baru untuk '.$u->name.' dibuat.'); }

    private function bagikanSandi(User $u, string $awal)
    {
        $terkirim = Notify::emailAktif() && AuthController::emailSandi($u, 'Akun Redaksi Koben untukmu', 'Halo '.$u->name.', akunmu di aplikasi Redaksi Koben sudah siap. Buat kata sandimu lewat tombol di bawah. Tautannya berlaku 3 hari.');

        return redirect('/admin/akun')->with('ok', $awal.($terkirim ? ' Tautan kata sandi sudah dikirim ke '.$u->email.'.' : ''))
            ->with('tautan', $terkirim ? null : ['nama' => $u->name, 'url' => AuthController::tautanSandi($u)]);
    }

    // Rubrik

    public function susunan(Request $r)
    {
        $e = Edition::current();
        $isi = Article::terisi($e?->id);
        $rubrik = Rubric::where('active', true)->orderBy('page_from')->get();
        $hal = [];
        for ($i = 1; $i <= 12; $i++) $hal[$i] = ['susun' => Susunan::jumlah($e?->id, $i), 'naskah' => $isi[$i] ?? collect(), 'rubrik' => $rubrik->first(fn ($x) => $x->page_from <= $i && $x->page_to >= $i)?->name ?? '–'];

        return view('admin.susunan', ['e' => $e, 'hal' => $hal, 'pilih' => max(1, min(12, (int) ($r->hal ?: 1)))]);
    }

    public function simpanSusunan(Request $r)
    {
        $aturan = ['hal' => 'required|integer|between:1,12', 'juga' => 'array', 'juga.*' => 'integer|between:1,12', 'slot' => 'required|array'];
        foreach (Susunan::JENIS as $k => [, $maks]) $aturan['slot.'.$k] = 'required|integer|between:0,'.$maks;
        $d = $r->validate($aturan);
        $e = Edition::current();
        abort_unless($e, 422, 'Belum ada edisi yang dibuka.');
        $jumlah = array_map('intval', array_intersect_key($d['slot'], Susunan::JENIS));
        abort_if(array_sum($jumlah) < 1, 422, 'Halaman paling sedikit punya satu posisi.');
        $hal = collect($d['juga'] ?? [])->push($d['hal'])->map(fn ($x) => (int) $x)->unique()->sort()->values();
        $selesai = $e->pages()->where('status', 'selesai')->whereIn('page', $hal)->pluck('page');
        abort_if($selesai->isNotEmpty(), 422, 'Halaman '.$selesai->join(', ').' sudah selesai dilayout. Buka kembali dulu di papan layout.');
        $nama = Susunan::nama($jumlah);
        $isi = Article::terisi($e->id);
        $lepas = 0;

        DB::transaction(function () use ($hal, $e, $jumlah, $nama, $isi, &$lepas) {
            foreach ($hal as $h) {
                $lama = Susunan::jumlah($e->id, $h);
                Susunan::simpan($e->id, $h, $jumlah);
                AuditLog::catat('Mengubah susunan halaman '.$h, $lama, $jumlah);
                foreach (($isi[$h] ?? collect())->filter(fn ($a) => ! isset($nama[$a->position])) as $a) {
                    $a->update(['position' => null]);
                    $a->log('Posisinya dihapus karena susunan halaman '.$h.' berubah');
                    $lepas++;
                }
            }
        });

        return redirect('/admin/susunan?hal='.$d['hal'])->with('ok', 'Susunan halaman '.$hal->join(', ').' tersimpan.'.($lepas ? ' '.$lepas.' naskah perlu dipilihkan posisi lagi.' : ''));
    }

    public function rubrik() { return view('admin.rubrik', ['daftar' => Rubric::with('users')->orderBy('page_from')->get()]); }

    public function simpanRubrik(Request $r, ?Rubric $x = null)
    {
        $d = $r->validate(['name' => 'required|string|max:60', 'page_from' => 'required|integer|between:1,12', 'page_to' => 'required|integer|between:1,12|gte:page_from'], ['page_to.gte' => 'Halaman akhir tidak boleh sebelum halaman awal.']);
        $x?->exists ? $x->update($d + ['active' => $r->boolean('active')]) : Rubric::create($d);

        return redirect('/admin/rubrik')->with('ok', 'Rubrik '.$d['name'].' tersimpan.');
    }

    // Titik absen

    public function titik() { return view('admin.titik', ['daftar' => Location::with('users')->orderBy('name')->get(), 'orang' => $this->tim('2099-12')]); }

    public function simpanTitik(Request $r, ?Location $x = null)
    {
        $d = $r->validate(['name' => 'required|string|max:80', 'lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180', 'radius' => 'required|integer|between:10,30', 'users' => 'nullable|array', 'users.*' => 'exists:users,id'], ['radius.between' => 'Radius harus 10 sampai 30 meter.']);
        $isi = ['name' => $d['name'], 'lat' => $d['lat'], 'lng' => $d['lng'], 'radius' => $d['radius'], 'for_all' => empty($d['users']), 'active' => ! $x?->exists || $r->boolean('active')];
        $lama = $x?->exists ? $x->only('name', 'lat', 'lng', 'radius', 'active') : null;
        $x?->exists ? $x->update($isi) : $x = Location::create($isi);
        $x->users()->sync($d['users'] ?? []);
        AuditLog::catat('Menyimpan titik absen '.$x->name, $lama, $isi);

        return redirect('/admin/titik')->with('ok', 'Titik '.$x->name.' tersimpan.');
    }

    // Edisi

    public function edisi() { return view('admin.edisi', ['daftar' => Edition::withCount('articles')->orderByDesc('number')->take(40)->get(), 'e' => Edition::current()]); }

    public function simpanEdisi(Request $r, ?Edition $x = null)
    {
        $d = $r->validate(['number' => ['required', 'integer', 'between:1,99999', Rule::unique('editions')->ignore($x?->id)], 'deadline' => 'required|date', 'week' => 'nullable|integer|between:1,5', 'published_on' => 'nullable|date'], ['number.unique' => 'Nomor edisi itu sudah ada.']);
        if (! $x?->exists) {
            abort_if(Edition::current(), 422, 'Masih ada edisi yang terbuka.');
            Edition::create($d + ['status' => 'terbuka']);
        } else {
            AuditLog::catat('Mengubah Edisi '.$x->number, $x->only('number', 'deadline', 'week', 'published_on'), $d);
            $x->update($d);
        }

        return redirect('/admin/edisi')->with('ok', 'Edisi '.$d['number'].' tersimpan.');
    }

    public function bukaEdisi(Edition $x)
    {
        abort_unless($x->status === 'selesai', 409, 'Edisi ini memang sedang terbuka.');
        DB::transaction(function () use ($x) {
            // Hanya satu edisi terbuka. Edisi yang ditutup sementara akan terbuka lagi setelah yang ini selesai.
            Edition::where('status', 'terbuka')->update(['status' => 'menunggu']);
            $x->update(['status' => 'terbuka', 'finished_at' => null]);
        });
        AuditLog::catat('Membuka kembali Edisi '.$x->number);

        return back()->with('ok', 'Edisi '.$x->number.' dibuka kembali.');
    }

    // Absensi dan izin

    public function absensi(Request $r)
    {
        $t = rescue(fn () => CarbonImmutable::createFromFormat('Y-m-d', (string) $r->tanggal)->startOfDay(), CarbonImmutable::today(), false);

        return view('admin.absensi', [
            't' => $t, 'daftar' => $this->tim($t->format('Y-m'))->map(fn ($u) => ['u' => $u] + Kehadiran::bulan($u, $t->format('Y-m'))[$t->toDateString()]),
            'izin' => Leave::with('user')->orderByRaw("case status when 'menunggu' then 0 else 1 end")->latest('from')->take(20)->get(),
            'libur' => Holiday::where('date', '>=', today()->subMonth())->orderBy('date')->get(),
            'catatan' => AuditLog::with('user')->where('action', 'like', 'Koreksi absensi%')->latest('id')->take(10)->get(),
        ]);
    }

    public function koreksi(Request $r, User $u)
    {
        $d = $r->validate(['date' => 'required|date|before_or_equal:today', 'status' => 'required|in:hadir,izin,alpha,batal', 'reason' => 'required|string|max:255'], ['reason.required' => 'Tulis alasan koreksinya.']);
        $this->belumTerkunci($u, substr($d['date'], 0, 7));
        $a = Attendance::where('user_id', $u->id)->whereDate('date', $d['date'])->first();
        $lama = Kehadiran::bulan($u, substr($d['date'], 0, 7))[$d['date']]['status'];
        $isi = ['status' => $d['status'], 'note' => $d['reason'], 'corrected' => true];
        $a ? $a->update($isi) : Attendance::create($isi + ['user_id' => $u->id, 'date' => $d['date']]);
        $teks = Kehadiran::NAMA[$d['status']] ?? 'Dibatalkan';
        AuditLog::catat('Koreksi absensi '.$u->name.', '.CarbonImmutable::parse($d['date'])->translatedFormat('j F Y'), ['status' => Kehadiran::NAMA[$lama]], ['status' => $teks], $d['reason']);
        Notify::kirim($u, 'Absensi dikoreksi', CarbonImmutable::parse($d['date'])->translatedFormat('l, j F').': '.$teks.'. '.$d['reason'], '/absensi');

        return back()->with('ok', 'Absensi '.$u->name.' dikoreksi.');
    }

    public function putusIzin(Request $r, Leave $l)
    {
        $d = $r->validate(['status' => 'required|in:disetujui,ditolak', 'decision_note' => 'nullable|string|max:255']);
        abort_unless($l->status === 'menunggu', 409, 'Pengajuan ini sudah diputuskan.');
        $l->update($d + ['decided_by' => $r->user()->id, 'decided_at' => now()]);
        Notify::kirim($l->user, 'Izin '.$d['status'], $l->range().'.'.(($d['decision_note'] ?? null) ? ' '.$d['decision_note'] : ''), '/absensi');

        return back()->with('ok', 'Izin '.$l->user->name.' '.$d['status'].'.');
    }

    public function simpanLibur(Request $r)
    {
        $d = $r->validate(['date' => 'required|date|unique:holidays,date', 'name' => 'required|string|max:80'], ['date.unique' => 'Tanggal itu sudah tercatat libur.']);
        Holiday::create($d);

        return back()->with('ok', 'Hari libur tersimpan.');
    }

    public function hapusLibur(Holiday $x)
    {
        $x->delete();

        return back()->with('ok', 'Hari libur dihapus.');
    }

    // Rekap dan statistik

    private function belumTerkunci(User $u, string $m): void
    {
        abort_if(MonthlyScore::where('user_id', $u->id)->where('month', $m)->exists(), 422, 'Bulan itu sudah dikunci.');
    }

    public function rekap(Request $r)
    {
        $m = AbsenController::bulan($r);
        $a = CarbonImmutable::parse($m.'-01');
        $orang = $this->kontributor($m)->map(fn ($u) => ['u' => $u, 'p' => Performa::hitung($u, $m)])->sortByDesc(fn ($x) => $x['p']['nilai'] ?? -1)->values();
        $b = $a->endOfMonth();
        $hadir = Attendance::where('status', 'hadir')->whereNotNull('checked_at')->whereBetween('checked_at', [$a, $b])->get();
        $tren = [];
        for ($i = 5; $i >= 0; $i--) {
            $x = $a->subMonths($i);
            $h = 0; $t = 0;
            foreach ($this->tim($x->format('Y-m')) as $u) { $n = Performa::hitung($u, $x->format('Y-m'))['hadir']; $h += $n['hadir']; $t += $n['dihitung']; }
            $tren[] = ['b' => $x, 'n' => $t ? round($h / $t * 100, 1) : null];
        }

        return view('admin.rekap', [
            'm' => $m, 'orang' => $orang, 'layouter' => $this->layouter($m)->map(fn ($u) => ['u' => $u, 'h' => Performa::hitung($u, $m)['hadir']]), 'terkunci' => MonthlyScore::where('month', $m)->exists(), 'bolehKunci' => $m < now()->format('Y-m'),
            'jam' => collect(range(0, 23))->mapWithKeys(fn ($j) => [$j => $hadir->filter(fn ($x) => $x->checked_at->hour === $j)->count()]),
            'rubrik' => Rubric::orderBy('page_from')->get()->map(fn ($x) => ['nama' => $x->name, 'n' => Article::counted($m)->where('rubric_id', $x->id)->count()]), 'tren' => $tren,
        ]);
    }

    public function kunci(Request $r)
    {
        $m = AbsenController::bulan($r);
        abort_unless($m < now()->format('Y-m'), 422, 'Bulan ini belum berakhir.');
        abort_if(MonthlyScore::where('month', $m)->exists(), 422, 'Bulan ini sudah dikunci.');
        DB::transaction(function () use ($m, $r) {
            foreach ($this->tim($m) as $u) {
                $p = Performa::hitung($u, $m);
                unset($p['terkunci'], $p['sementara']);
                MonthlyScore::create(['user_id' => $u->id, 'month' => $m, 'data' => $p, 'locked_by' => $r->user()->id, 'locked_at' => now()]);
            }
            AuditLog::catat('Mengunci rekap '.$m);
        });

        return back()->with('ok', 'Rekap dikunci. Perubahan target atau bobot tidak lagi memengaruhi bulan ini.');
    }

    public function unduhRekap(Request $r)
    {
        $m = AbsenController::bulan($r);
        $b = [['Nama', 'Peran', 'Rubrik', 'Naskah', 'Target', 'Disetujui', 'Sudah tayang', 'Hadir', 'Izin', 'Alpha', 'Nilai naskah', 'Nilai link', 'Nilai hadir', 'Performa', 'Kategori']];
        foreach ($this->kontributor($m) as $u) {
            $p = Performa::hitung($u, $m);
            $b[] = [$u->name, $u->rolesText(), $u->rubrics->pluck('name')->implode(', '), $p['naskah'], $p['target'], $p['setuju'], $p['tayang'], $p['hadir']['hadir'], $p['hadir']['izin'], $p['hadir']['alpha'], $p['n_naskah'], $p['n_link'], $p['n_hadir'], $p['nilai'], $p['kategori']];
        }
        foreach ($this->layouter($m) as $u) {
            $h = Performa::hitung($u, $m)['hadir'];
            $b[] = [$u->name, $u->rolesText(), null, null, null, null, null, $h['hadir'], $h['izin'], $h['alpha'], null, null, null, null, null];
        }

        return response(Berkas::xlsx('Rekap '.$m, $b), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => 'attachment; filename="Rekap-Koben-'.$m.'.xlsx"']);
    }

    // Pengaturan umum

    public function pengaturan() { return view('admin.pengaturan', ['kamus' => DB::table('kamus')->orderBy('kata')->pluck('kata'), 'catatan' => AuditLog::with('user')->latest('id')->take(15)->get()]); }

    public function simpanPengaturan(Request $r)
    {
        $d = $r->validate([
            'bobot_naskah' => 'required|integer|between:0,100', 'bobot_link' => 'required|integer|between:0,100', 'bobot_hadir' => 'required|integer|between:0,100',
            'hari_deadline' => 'required|integer|between:1,5', 'jam_deadline' => 'required|date_format:H:i', 'ingat_h2' => 'required|date_format:H:i', 'ingat_h1' => 'required|date_format:H:i', 'ingat_h0' => 'required|date_format:H:i', 'geser_hijriah' => 'required|integer|between:-3,3',
        ]);
        abort_unless($d['bobot_naskah'] + $d['bobot_link'] + $d['bobot_hadir'] === 100, 422, 'Jumlah ketiga bobot harus 100.');
        $lama = [];
        foreach ($d as $k => $v) $lama[$k] = Setelan::get($k);
        foreach ($d as $k => $v) Setelan::set($k, $v);
        AuditLog::catat('Mengubah pengaturan', $lama, $d);

        return back()->with('ok', 'Pengaturan tersimpan.');
    }

    public function hapusKamus(string $kata)
    {
        DB::table('kamus')->where('kata', $kata)->delete();

        return back()->with('ok', '"'.$kata.'" dihapus dari kamus Koben.');
    }
}
