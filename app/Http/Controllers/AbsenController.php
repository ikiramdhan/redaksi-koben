<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Leave;
use App\Support\Img;
use App\Support\Kehadiran;
use App\Support\Notify;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AbsenController extends Controller
{
    public const AKURASI = 30;

    public function index(Request $r)
    {
        $m = self::bulan($r);

        return view('absen.index', [
            'm' => $m, 'hari' => Kehadiran::bulan($r->user(), $m), 'n' => Kehadiran::ringkas($r->user(), $m),
            'izin' => $r->user()->leaves()->latest('from')->take(10)->get(),
        ]);
    }

    public static function bulan(Request $r): string
    {
        return preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', (string) $r->bulan) ? $r->bulan : now()->format('Y-m');
    }

    public function masuk(Request $r)
    {
        $sudah = $this->hariIni($r);

        return view('absen.masuk', ['sudah' => $sudah?->status === 'hadir' ? $sudah : null, 'titik' => Kehadiran::titik($r->user())]);
    }

    private function hariIni(Request $r): ?Attendance { return Attendance::where('user_id', $r->user()->id)->whereDate('date', today())->first(); }

    /** Langkah 1: server menghitung jarak. Lolos berarti boleh mengirim foto selama 3 menit. */
    public function cek(Request $r)
    {
        $d = $r->validate(['lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180', 'akurasi' => 'required|numeric|min:0']);
        $r->session()->forget('absen');
        if ($this->hariIni($r)?->status === 'hadir') return response()->json(['ok' => false, 'pesan' => 'Kamu sudah absen hari ini.'], 422);
        if (! preg_match('/Mobi|Android|iPhone|iPad/i', (string) $r->userAgent())) return response()->json(['ok' => false, 'pesan' => 'Absen hanya bisa lewat ponsel.'], 422);

        $aplikasi = AplikasiController::dariAplikasi($r);
        if ($r->user()->android_only && ! $aplikasi) return response()->json(['ok' => false, 'pesan' => 'Akunmu wajib absen lewat aplikasi Android. Unduh di '.url('/android').'.'], 422);
        if ($r->boolean('tiruan')) {
            \App\Models\AuditLog::catat('Lokasi tiruan ditolak: '.$r->user()->name, null, ['lat' => $d['lat'], 'lng' => $d['lng']]);
            Notify::peran('admin', 'Lokasi tiruan ditolak', $r->user()->name.' mencoba absen dengan lokasi tiruan pukul '.now()->format('H.i').'.', '/admin/absensi');

            return response()->json(['ok' => false, 'pesan' => 'Ponselmu memakai lokasi tiruan. Matikan aplikasi pengubah lokasi, lalu coba lagi.'], 422);
        }

        $titik = Kehadiran::titik($r->user());
        if ($titik->isEmpty()) return response()->json(['ok' => false, 'pesan' => 'Admin belum mengisi titik absen.'], 422);
        if ($d['akurasi'] > self::AKURASI) {
            self::catatGagal($r, 'akurasi '.round($d['akurasi']).' m');
            return response()->json(['ok' => false, 'akurasi' => (int) round($d['akurasi']), 'pesan' => 'Sinyal lokasi belum akurat (± '.round($d['akurasi']).' m). Nyalakan Wi-Fi ponsel, mendekat ke jendela, lalu coba lagi.'], 422);
        }
        $dekat = $titik->map(fn ($t) => ['t' => $t, 'j' => Kehadiran::jarak($d['lat'], $d['lng'], $t->lat, $t->lng)])
            ->sortBy(fn ($x) => $x['j'] - $x['t']->radius)->first();
        $j = (int) ceil($dekat['j']);
        $info = ['titik' => $dekat['t']->name, 'jarak' => $j, 'radius' => $dekat['t']->radius, 'akurasi' => (int) round($d['akurasi'])];
        if ($dekat['j'] > $dekat['t']->radius) {
            self::catatGagal($r, 'jarak '.$j.' m dari '.$dekat['t']->name.', akurasi '.$info['akurasi'].' m');
            return response()->json($info + ['ok' => false, 'luar' => true, 'pesan' => 'Kamu '.number_format($j, 0, ',', '.').' m dari '.$dekat['t']->name.'. Absen baru bisa di dalam '.$dekat['t']->radius.' m.'], 422);
        }
        $r->session()->put('absen', ['id' => $dekat['t']->id, 'nama' => $dekat['t']->name, 'lat' => $d['lat'], 'lng' => $d['lng'], 'akurasi' => $info['akurasi'], 'jarak' => $j, 'sumber' => $aplikasi ? 'android' : 'web', 'sampai' => now()->addMinutes(3)->timestamp]);

        return response()->json($info + ['ok' => true]);
    }

    /** Ponsel tidak memberi lokasi sama sekali. */
    public function gagal(Request $r)
    {
        $d = $r->validate(['kode' => 'required|integer|between:0,9']);
        self::catatGagal($r, [1 => 'izin lokasi ditolak', 2 => 'lokasi ponsel mati atau tidak tersedia', 3 => 'lokasi tidak didapat sampai waktu habis'][$d['kode']] ?? 'galat lain');

        return response()->noContent();
    }

    /** Catatan 14 hari untuk mencari penyebab absen gagal. Koordinatnya tidak disimpan. */
    private static function catatGagal(Request $r, string $sebab): void
    {
        rescue(fn () => Log::build(['driver' => 'daily', 'path' => storage_path('logs/absen.log'), 'days' => 14])->info($r->user()->name.': '.$sebab, ['lewat' => AplikasiController::dariAplikasi($r) ? 'aplikasi' : 'web', 'ponsel' => mb_substr((string) $r->userAgent(), 0, 120)]));
    }

    /** Langkah 2: absen baru tercatat setelah foto wajah diterima. */
    public function foto(Request $r)
    {
        $r->validate(['foto' => 'required|file|mimetypes:image/jpeg|max:6144']);
        $s = $r->session()->get('absen');
        if (! $s || $s['sampai'] < now()->timestamp) return response()->json(['ok' => false, 'ulang' => true, 'pesan' => 'Waktu foto habis. Cek lokasi sekali lagi.'], 422);
        $jpg = Img::kecilkan($r->file('foto')->getRealPath(), 960, 80);
        if (! $jpg) return response()->json(['ok' => false, 'pesan' => 'Foto tidak terbaca. Ambil ulang.'], 422);

        $path = 'absen/'.now()->format('Y-m').'/'.Str::uuid().'.jpg';
        Storage::put($path, $jpg);
        $isi = ['status' => 'hadir', 'checked_at' => now(), 'location_id' => $s['id'], 'location_name' => $s['nama'], 'lat' => $s['lat'], 'lng' => $s['lng'], 'accuracy' => $s['akurasi'], 'distance' => $s['jarak'], 'photo' => $path, 'source' => $s['sumber'], 'note' => null, 'corrected' => false];
        try {
            $a = $this->hariIni($r);
            if ($a?->status === 'hadir') throw new \RuntimeException;
            $a ? $a->update($isi) : Attendance::create($isi + ['user_id' => $r->user()->id, 'date' => today()]);
        } catch (UniqueConstraintViolationException|\RuntimeException) {
            Storage::delete($path);
        }
        $r->session()->forget('absen');

        return response()->json(['ok' => true, 'jam' => now()->format('H.i')]);
    }

    public function lihatFoto(Request $r, Attendance $a)
    {
        abort_unless($r->user()->id === $a->user_id || $r->user()->has('admin'), 403);
        abort_unless($a->photo && Storage::exists($a->photo), 404);

        return Storage::response($a->photo, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    public function izin(Request $r)
    {
        $d = $r->validate([
            'type' => 'required|in:izin,sakit', 'from' => 'required|date|after_or_equal:'.today()->subDays(2)->toDateString(),
            'to' => 'required|date|after_or_equal:from', 'reason' => 'required|string|max:500', 'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:8192',
        ], ['from.after_or_equal' => 'Izin paling lambat diajukan 2 hari setelah tanggalnya.', 'to.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.']);
        abort_if(Carbon::parse($d['from'])->diffInDays($d['to']) > 30, 422, 'Satu pengajuan paling lama 31 hari.');
        $bentrok = $r->user()->leaves()->where('status', '!=', 'ditolak')->where('from', '<=', $d['to'])->where('to', '>=', $d['from'])->exists();
        abort_if($bentrok, 422, 'Sudah ada pengajuan izin pada tanggal itu.');
        if ($r->hasFile('attachment')) $d['attachment'] = $r->file('attachment')->store('izin');
        $l = $r->user()->leaves()->create($d);
        Notify::peran('admin', 'Pengajuan izin baru', $r->user()->name.', '.$l->range().'. '.$l->reason, '/admin/absensi');

        return redirect('/absensi')->with('ok', 'Pengajuan terkirim. Kamu diberi tahu setelah admin memutuskan.');
    }

    public function lampiran(Request $r, Leave $l)
    {
        abort_unless($r->user()->id === $l->user_id || $r->user()->has('admin'), 403);
        abort_unless($l->attachment && Storage::exists($l->attachment), 404);

        return Storage::response($l->attachment);
    }
}
