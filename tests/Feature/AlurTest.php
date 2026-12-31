<?php

namespace Tests\Feature;

use App\Http\Controllers\NaskahController;
use App\Models\Article;
use App\Models\Attendance;
use App\Models\Edition;
use App\Models\Location;
use App\Models\MonthlyScore;
use App\Models\Rubric;
use App\Models\Target;
use App\Models\User;
use App\Support\Edisi;
use App\Support\Kehadiran;
use App\Support\Pengingat;
use App\Support\Performa;
use App\Support\Setelan;
use App\Support\Susunan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlurTest extends TestCase
{
    use RefreshDatabase;

    private const HP = 'Mozilla/5.0 (Linux; Android 14) Mobile';

    protected function setUp(): void
    {
        parent::setUp();
        Setelan::lupa();
        Susunan::lupa();
        Storage::fake('local');
        Http::fake(['kobennews.id/*' => Http::response('ok'), '*' => Http::response('', 201)]);
        Carbon::setTestNow('2026-12-29 10:00:00'); // Selasa
    }

    private function orang(array $peran = ['kontributor'], array $rubrik = ['Smart City'], int $target = 8, int $cadangan = 2, array $lain = []): User
    {
        $u = User::factory()->create(['roles' => $peran] + $lain);
        $u->rubrics()->sync(Rubric::whereIn('name', $rubrik)->pluck('id'));
        Target::create(['user_id' => $u->id, 'month' => '2026-01', 'amount' => $target, 'reserve' => $cadangan]);

        return $u;
    }

    private function edisi(int $n = 46): Edition { return Edition::create(['number' => $n, 'deadline' => '2026-12-30 17:00:00']); }

    private function isi(User $u, string $judul = 'Judul naskah'): array
    {
        return ['title' => $judul, 'body' => "Paragraf satu.\n\nParagraf dua.", 'rubric_id' => $u->rubrics()->value('rubrics.id')];
    }

    private function kirimNaskah(User $u, string $judul = 'Judul naskah'): Article
    {
        $a = $u->articles()->create(['rubric_id' => $u->rubrics()->value('rubrics.id'), 'status' => 'draf']);
        $this->actingAs($u)->post("/naskah/{$a->id}/kirim", $this->isi($u, $judul))->assertRedirect('/naskah');

        return $a->fresh();
    }

    private function setujui(User $editor, Article $a): Article
    {
        $this->actingAs($editor)->get("/editor/{$a->id}")->assertOk();
        $this->put("/editor/{$a->id}/putuskan", ['aksi' => 'setuju', 'title' => $a->title, 'body' => $a->body.' Dikoreksi.', 'rubric_id' => $a->rubric_id])->assertRedirect('/editor');

        return $a->fresh();
    }

    public function test_absen_hanya_di_dalam_radius_dan_wajib_foto(): void
    {
        $u = $this->orang();
        Location::create(['name' => 'Kantor', 'lat' => -6.1702, 'lng' => 106.6403, 'radius' => 30]);
        $foto = fn () => UploadedFile::fake()->image('w.jpg', 800, 600);
        $this->actingAs($u)->withHeader('User-Agent', self::HP);

        // Tanpa cek lokasi, foto ditolak.
        $this->postJson('/absen/foto', ['foto' => $foto()])->assertStatus(422);
        // 40 m ke utara: ditolak dan jaraknya disebut.
        $this->postJson('/absen/cek', ['lat' => -6.1702 + 40 / 111195, 'lng' => 106.6403, 'akurasi' => 5])->assertStatus(422)->assertJson(['luar' => true])->assertJsonFragment(['jarak' => 40]);
        $this->postJson('/absen/foto', ['foto' => $foto()])->assertStatus(422);
        // Akurasi buruk ditolak.
        $this->postJson('/absen/cek', ['lat' => -6.1702, 'lng' => 106.6403, 'akurasi' => 80])->assertStatus(422);
        // 20 m: lolos, tetapi belum tercatat sebelum foto.
        $this->postJson('/absen/cek', ['lat' => -6.1702 + 20 / 111195, 'lng' => 106.6403, 'akurasi' => 5])->assertOk();
        $this->assertSame(0, Attendance::count());
        $this->postJson('/absen/foto', [])->assertStatus(422);
        $this->postJson('/absen/foto', ['foto' => $foto()])->assertOk();
        $this->assertSame('hadir', Kehadiran::hariIni($u));
        // Dua kali sehari tidak bisa.
        $this->postJson('/absen/cek', ['lat' => -6.1702, 'lng' => 106.6403, 'akurasi' => 5])->assertStatus(422);
        $this->assertSame(1, Attendance::count());

        // Foto hanya untuk pemilik dan admin.
        $id = Attendance::first()->id;
        $this->get("/absen/$id/foto")->assertOk();
        $this->actingAs($this->orang())->get("/absen/$id/foto")->assertForbidden();
        $this->actingAs($this->orang(['admin']))->get("/absen/$id/foto")->assertOk();
    }

    public function test_absen_ditolak_dari_laptop_dan_saat_waktu_foto_habis(): void
    {
        $u = $this->orang();
        Location::create(['name' => 'Kantor', 'lat' => -6.17, 'lng' => 106.64, 'radius' => 30]);
        $d = ['lat' => -6.17, 'lng' => 106.64, 'akurasi' => 5];
        $this->actingAs($u)->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0)')->postJson('/absen/cek', $d)->assertStatus(422);
        $this->withHeader('User-Agent', self::HP)->postJson('/absen/cek', $d)->assertOk();
        Carbon::setTestNow(now()->addMinutes(4));
        $this->postJson('/absen/foto', ['foto' => UploadedFile::fake()->image('w.jpg')])->assertStatus(422);
        $this->assertSame(0, Attendance::count());
    }

    public function test_titik_khusus_hanya_untuk_akun_yang_dipilih(): void
    {
        [$a, $b] = [$this->orang(), $this->orang()];
        Location::create(['name' => 'Khusus', 'lat' => -6.17, 'lng' => 106.64, 'radius' => 30, 'for_all' => false])->users()->sync([$a->id]);
        $d = ['lat' => -6.17, 'lng' => 106.64, 'akurasi' => 5];
        $this->withHeader('User-Agent', self::HP);
        $this->actingAs($a)->postJson('/absen/cek', $d)->assertOk();
        $this->actingAs($b)->postJson('/absen/cek', $d)->assertStatus(422);
    }

    public function test_alpha_otomatis_dan_izin_menggantikannya(): void
    {
        $u = $this->orang(lain: ['start_date' => '2026-12-28']);
        $admin = $this->orang(['admin']);
        $h = fn () => Kehadiran::bulan($u, '2026-12');
        $this->assertSame('alpha', $h()['2026-12-28']['status']);
        $this->assertSame('belum', $h()['2026-12-29']['status']);
        $this->assertSame('libur', $h()['2026-12-27']['status']);

        $this->actingAs($u)->post('/izin', ['type' => 'sakit', 'from' => '2026-12-28', 'to' => '2026-12-28', 'reason' => 'Demam'])->assertRedirect('/absensi');
        $this->assertSame('menunggu', $h()['2026-12-28']['status']);
        $l = $u->leaves()->first();
        $this->post("/admin/izin/{$l->id}", ['status' => 'disetujui'])->assertForbidden();
        $this->actingAs($admin)->post("/admin/izin/{$l->id}", ['status' => 'disetujui']);
        $this->assertSame('izin', $h()['2026-12-28']['status']);

        $this->actingAs($u)->post('/izin', ['type' => 'izin', 'from' => '2026-12-25', 'to' => '2026-12-25', 'reason' => 'Telat'])->assertSessionHasErrors('from');
    }

    public function test_contoh_rina_menghasilkan_78_2(): void
    {
        $this->assertSame(78.2, Performa::nilai(75, 75, 18 / 21 * 100, [50, 20, 30]));
        $this->assertSame('Baik', Performa::kategori(78.2));
        // Komponen kosong dilewati, bobotnya dibagi.
        $this->assertSame(round((50 * 50 + 100 * 30) / 80, 1), Performa::nilai(50, null, 100, [50, 20, 30]));
        $this->assertNull(Performa::nilai(null, null, null, [50, 20, 30]));

        // Dihitung dari data: 22 hari wajib, 18 hadir, 1 izin, 3 alpha; 6 dari 8 naskah; 3 dari 4 tayang.
        $u = $this->orang(lain: ['start_date' => '2026-10-01']);
        $hari = array_keys(array_filter(Kehadiran::bulan($u, '2026-10'), fn ($x) => $x['wajib']));
        $this->assertCount(22, $hari);
        foreach ($hari as $i => $d) {
            if ($i < 19) Attendance::create(['user_id' => $u->id, 'date' => $d, 'status' => $i < 18 ? 'hadir' : 'izin']);
        }
        for ($i = 0; $i < 6; $i++) {
            $u->articles()->create(['rubric_id' => 1, 'title' => "N$i", 'body' => 'x', 'status' => $i < 4 ? 'selesai' : 'terkirim', 'first_submitted_at' => '2026-10-10 10:00', 'news_url' => $i < 3 ? "https://kobennews.id/n$i/" : null]);
        }
        $this->assertSame(78.2, Performa::hitung($u, '2026-10')['nilai']);
    }

    public function test_alur_naskah_sampai_edisi_berikutnya(): void
    {
        $e = $this->edisi();
        $u = $this->orang();
        $editor = $this->orang(['editor']);
        $lay = $this->orang(['layouter', 'kontributor']);

        $a = $this->kirimNaskah($u);
        $this->assertSame('terkirim', $a->status);
        $this->assertSame($e->id, $a->edition_id);
        $this->assertSame(1, $editor->notifs()->count());
        // Terkunci setelah dikirim.
        $this->actingAs($u)->putJson("/naskah/{$a->id}", $this->isi($u))->assertStatus(409);
        // Layouter belum menerima naskah yang belum disetujui.
        $this->actingAs($lay)->get('/layout?hal=5')->assertOk()->assertDontSee('Judul naskah');

        // Dua kali revisi tetap satu hitungan.
        foreach ([1, 2] as $_) {
            $this->actingAs($editor)->get("/editor/{$a->id}");
            $this->put("/editor/{$a->id}/putuskan", ['aksi' => 'revisi', 'title' => 'J', 'body' => 'B', 'rubric_id' => $a->rubric_id])->assertSessionHasErrors('editor_note');
            $this->put("/editor/{$a->id}/putuskan", ['aksi' => 'revisi', 'editor_note' => 'Tambah kutipan', 'title' => 'J', 'body' => 'B', 'rubric_id' => $a->rubric_id])->assertRedirect('/editor');
            $this->actingAs($u)->post("/naskah/{$a->id}/kirim", $this->isi($u))->assertRedirect('/naskah');
        }
        $this->assertSame(1, Performa::hitung($u, '2026-12')['naskah']);
        $this->assertSame(3, $editor->notifs()->count());

        $a = $this->setujui($editor, $a);
        $this->assertSame('siap', $a->status);
        $this->assertStringNotContainsString('Dikoreksi', $a->original()->body);
        $this->actingAs($lay)->get('/layout?hal=5')->assertSee('Judul naskah');

        // Paket unduhan berisi docx dan foto yang sama persis dengan aslinya.
        $foto = UploadedFile::fake()->image('asli.jpg', 1600, 1000)->getContent();
        Storage::put('naskah/x.jpg', $foto);
        $a->photos()->create(['path' => 'naskah/x.jpg', 'name' => 'asli.jpg', 'width' => 1600, 'height' => 1000, 'caption' => 'Warga', 'photographer' => 'Rina']);
        $z = new \ZipArchive;
        $z->open($this->get('/layout/unduh?hal=5')->assertOk()->baseResponse->getFile()->getPathname());
        $n = 'H05_Smart-City_judul-naskah';
        $this->assertSame($foto, $z->getFromName("$n/{$n}_foto01.jpg"));
        file_put_contents($t = tempnam('/tmp', 'd'), $z->getFromName("$n/$n.docx"));
        $d = new \ZipArchive;
        $d->open($t);
        $this->assertStringContainsString('Paragraf dua. Dikoreksi.', $d->getFromName('word/document.xml'));

        // Editor mengubah setelah diunduh: layouter mendapat tanda versi baru.
        Carbon::setTestNow(now()->addMinutes(5));
        $this->actingAs($editor)->put("/editor/{$a->id}", ['title' => 'Judul naskah', 'body' => 'Baru', 'rubric_id' => $a->rubric_id]);
        $this->assertTrue($a->fresh()->hasNewVersion());

        // Edisi baru bisa ditutup setelah 12 halaman selesai.
        $cad = $this->kirimNaskah($u, 'Belum terpakai');
        $this->actingAs($lay)->post('/layout/selesaikan')->assertSessionHas('gagal');
        for ($i = 1; $i <= 12; $i++) $this->post("/layout/halaman/$i", ['aksi' => 'selesai'])->assertRedirect();
        $this->assertSame('selesai', $a->fresh()->status);
        $this->post('/layout/selesaikan')->assertSessionHas('ok');
        $baru = Edition::current();
        $this->assertSame(47, $baru->number);
        $this->assertSame('2027-01-05 17:00:00', $baru->deadline->toDateTimeString());
        $this->assertSame($baru->id, $cad->fresh()->edition_id);
        $this->assertSame($e->id, $a->fresh()->edition_id);
        $this->assertSame($baru->id, $this->kirimNaskah($u, 'Untuk 47')->edition_id);
        $this->assertSame(1, Edition::where('status', 'terbuka')->count());
    }

    public function test_naskah_setelah_target_menjadi_cadangan_dan_menggantikan_yang_ditolak(): void
    {
        $this->edisi();
        $u = $this->orang(target: 10, cadangan: 2);
        $editor = $this->orang(['editor']);
        $n = [];
        for ($i = 1; $i <= 12; $i++) { Carbon::setTestNow(now()->addSecond()); $n[$i] = $this->kirimNaskah($u, "Naskah $i"); }
        $this->assertFalse($n[10]->reserve);
        $this->assertTrue($n[11]->reserve);
        $this->assertTrue($n[12]->reserve);

        $this->actingAs($editor)->get("/editor/{$n[1]->id}");
        $this->put("/editor/{$n[1]->id}/putuskan", ['aksi' => 'tolak', 'editor_note' => 'Bukan berita', 'title' => 'x', 'body' => 'x', 'rubric_id' => $n[1]->rubric_id]);
        $this->assertSame('ditolak', $n[1]->fresh()->status);
        $this->assertFalse($n[11]->fresh()->reserve);
        $this->assertTrue($n[12]->fresh()->reserve);
        $this->assertSame(11, Performa::hitung($u, '2026-12')['naskah']);
    }

    public function test_link_berita_hanya_dari_kobennews(): void
    {
        $this->assertSame('https://kobennews.id/berita-a/', NaskahController::rapikan('http://www.kobennews.id/berita-a?utm=x#y'));
        foreach (['https://kobennews.id', 'https://kobennews.id.jahat.com/a', 'https://jahat.com/kobennews.id', 'https://redaksi.kobennews.id/a', 'https://x@kobennews.id/a', 'https://kobennews.id:8080/a', 'javascript:alert(1)'] as $x) $this->assertNull(NaskahController::rapikan($x), $x);

        $this->edisi();
        $u = $this->orang();
        $editor = $this->orang(['editor']);
        $a = $this->setujui($editor, $this->kirimNaskah($u, 'A'));
        $b = $this->setujui($editor, $this->kirimNaskah($u, 'B'));
        $this->actingAs($u)->post("/naskah/{$a->id}/link", ['news_url' => 'https://contoh.com/a'])->assertSessionHasErrors('link'.$a->id);
        $this->post("/naskah/{$a->id}/link", ['news_url' => 'https://kobennews.id/berita-a'])->assertSessionHas('ok');
        $this->post("/naskah/{$b->id}/link", ['news_url' => 'http://kobennews.id/berita-a/?x=1'])->assertSessionHasErrors('link'.$b->id);
        $p = Performa::hitung($u, '2026-12');
        $this->assertSame([1, 2, 50.0], [$p['tayang'], $p['setuju'], $p['n_link']]);
    }

    public function test_hak_akses_dan_kepemilikan(): void
    {
        $this->edisi();
        [$a, $b] = [$this->orang(), $this->orang(rubrik: ['LIVE'])];
        $n = $this->kirimNaskah($a);
        $this->actingAs($b);
        foreach (["/naskah/{$n->id}", "/editor/{$n->id}", '/editor', '/layout', '/admin', '/admin/akun', '/layout/unduh'] as $x) $this->get($x)->assertForbidden();
        $d = $b->articles()->create(['rubric_id' => $b->rubrics()->value('rubrics.id')]);
        $this->putJson("/naskah/{$d->id}", ['title' => 'x', 'rubric_id' => $a->rubrics()->value('rubrics.id')])->assertStatus(422);
        $this->app['auth']->forgetGuards();
        $this->get('/naskah')->assertRedirect('/masuk');
    }

    public function test_bulan_terkunci_tidak_berubah(): void
    {
        $admin = $this->orang(['admin']);
        $u = $this->orang(target: 8);
        $u->articles()->create(['rubric_id' => 1, 'title' => 'x', 'body' => 'x', 'status' => 'selesai', 'first_submitted_at' => '2026-11-10 10:00']);
        $lama = Performa::hitung($u, '2026-11')['nilai'];
        $this->actingAs($admin)->post('/admin/rekap/kunci?bulan=2026-12')->assertSessionHas('gagal');
        $this->post('/admin/rekap/kunci?bulan=2026-11')->assertSessionHas('ok');
        Target::where('user_id', $u->id)->update(['amount' => 1]);
        Setelan::set('bobot_naskah', 100);
        $this->assertSame($lama, Performa::hitung($u, '2026-11')['nilai']);
        $this->assertSame(1, MonthlyScore::count());
        $this->post("/admin/absensi/{$u->id}", ['date' => '2026-11-10', 'status' => 'hadir', 'reason' => 'x'])->assertSessionHas('gagal');
        $this->get('/admin/rekap/unduh?bulan=2026-11')->assertOk();
    }

    public function test_layouter_ikut_absen_tanpa_nilai_naskah(): void
    {
        Carbon::setTestNow('2027-01-05 10:00:00');
        Location::create(['name' => 'DIKP', 'lat' => -6.1712008, 'lng' => 106.6404784, 'radius' => 30, 'for_all' => true, 'active' => true]);
        $l = $this->orang(['layouter'], [], 0, 0, ['name' => 'Afri', 'work_days' => [1, 2, 3, 4, 5], 'start_date' => '2027-01-04']);
        $admin = $this->orang(['admin'], [], 0, 0, ['name' => 'Bos', 'work_days' => []]);
        $editor = $this->orang(['editor'], [], 0, 0, ['work_days' => []]);

        $this->actingAs($editor)->get('/absen')->assertForbidden();
        $this->actingAs($admin)->get('/absensi')->assertForbidden();
        $this->actingAs($l)->get('/layout')->assertOk()->assertSee('Kamu belum absen hari ini')->assertSee('href="/absensi"', false);
        $this->get('/naskah')->assertForbidden();
        $this->get('/absen')->assertOk()->assertSee('DIKP');
        $hp = ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) Mobile'];
        $this->postJson('/absen/cek', ['lat' => -6.1712008, 'lng' => 106.6404784, 'akurasi' => 8], $hp)->assertOk();
        $this->post('/absen/foto', ['foto' => UploadedFile::fake()->image('a.jpg', 600, 800)], $hp + ['Accept' => 'application/json'])->assertOk();
        $this->get('/layout')->assertDontSee('Kamu belum absen hari ini');
        $this->get('/absensi')->assertOk();
        $this->post('/izin', ['type' => 'izin', 'from' => '2027-01-06', 'to' => '2027-01-06', 'reason' => 'Urusan keluarga'])->assertRedirect('/absensi');

        $this->actingAs($admin)->get('/admin/absensi?tanggal=2027-01-05')->assertSee('Afri')->assertSee('Hadir');
        $this->get('/admin/absensi?tanggal=2027-01-04')->assertSee('Alpha');
        $this->get('/admin/titik')->assertSee('Afri');
        $this->get('/admin/rekap')->assertOk()->assertSee('Kehadiran layouter')->assertSeeInOrder(['Afri', 'Hadir', '1', 'alpha', '1']);
        $this->get('/admin/rekap/unduh')->assertOk();
        $this->get('/admin')->assertOk();
        Carbon::setTestNow('2027-02-01 10:00:00');
        $this->post('/admin/rekap/kunci?bulan=2027-01')->assertSessionHas('ok');
        $this->get('/admin/rekap?bulan=2027-01')->assertOk()->assertSee('Kehadiran layouter');
    }

    public function test_deadline_selasa_diingatkan_mulai_jumat_dan_harinya_bisa_diubah(): void
    {
        $e = Edition::create(['number' => 1, 'deadline' => '2027-01-19 17:00:00']);
        $u = $this->orang();
        Carbon::setTestNow('2027-01-15 09:00:00'); // Jumat, karena dua hari sebelumnya Minggu
        $this->assertSame(['h2'], Pengingat::jalankan());
        $this->assertStringContainsString('Selasa', $u->notifs()->latest('id')->first()->title);
        Carbon::setTestNow('2027-01-17 09:00:00');
        $this->assertSame([], Pengingat::jalankan());
        Carbon::setTestNow('2027-01-18 09:00:00');
        $this->assertSame(['h1'], Pengingat::jalankan());

        $isi = ['bobot_naskah' => 50, 'bobot_link' => 20, 'bobot_hadir' => 30, 'jam_deadline' => '17:00', 'ingat_h2' => '09:00', 'ingat_h1' => '09:00', 'ingat_h0' => '08:00', 'geser_hijriah' => 0];
        $this->assertSame('2027-01-26 17:00:00', \App\Support\Edisi::deadlineBerikut($e)->toDateTimeString());
        $this->actingAs($this->orang(['admin']))->post('/admin/pengaturan', $isi + ['hari_deadline' => 4])->assertSessionHas('ok');
        $this->assertSame('2027-01-21 17:00:00', \App\Support\Edisi::deadlineBerikut($e)->toDateTimeString());
    }

    public function test_pengingat_hanya_ke_yang_belum_beres(): void
    {
        $this->edisi();
        [$a, $b] = [$this->orang(), $this->orang()];
        $admin = $this->orang(['admin']);
        Carbon::setTestNow('2026-12-28 08:59:00');
        $this->assertSame([], Pengingat::jalankan());
        Carbon::setTestNow('2026-12-28 09:00:00');
        $this->assertSame(['h2'], Pengingat::jalankan());
        $this->assertSame([], Pengingat::jalankan());
        $this->assertSame([1, 1], [$a->notifs()->count(), $b->notifs()->count()]);
        $this->kirimNaskah($a);
        Carbon::setTestNow('2026-12-29 09:00:30');
        $this->assertSame(['h1'], Pengingat::jalankan());
        $this->assertSame([1, 2], [$a->notifs()->count(), $b->notifs()->count()]);
        Carbon::setTestNow('2026-12-30 17:00:00');
        $this->assertSame(['tutup'], Pengingat::jalankan());
        $this->assertStringContainsString($b->name, $admin->notifs()->latest('id')->first()->body);
        // Setelah deadline tetap diterima, dengan tanda terlambat.
        Carbon::setTestNow('2026-12-31 09:00:00');
        $this->assertTrue($this->kirimNaskah($b)->late);
    }

    public function test_kepala_koran_mengikuti_edisi(): void
    {
        $this->edisi();
        $this->get('/masuk')->assertOk()->assertSee('Edisi 46')->assertSee('Pekan 5/Desember 2026')->assertSee('Th.MMXXVI/Pekan 5/Desember 2026/Rajab 1448 H')->assertSee('Deadline Edisi 46 besok, Rabu 17.00.');
        Carbon::setTestNow('2026-12-31 09:00:00');
        $k = Edisi::kepala();
        $this->assertSame([31, 'Kamis', 'Hari ini', 'Sekarang Edisi 46, Pekan 5 Desember.'], [$k['tanggal'], $k['hari'], $k['atas'], $k['pesan']]);
    }

    public function test_akun_baru_membuat_kata_sandi_sendiri(): void
    {
        $admin = $this->orang(['admin']);
        $this->actingAs($admin)->post('/admin/akun', ['name' => 'Sari', 'email' => 'Sari@Contoh.com', 'roles' => ['kontributor', 'layouter'], 'work_days' => [1, 2], 'start_date' => '2026-12-01', 'rubrics' => [1, 3], 'amount' => 5, 'reserve' => 1, 'active' => 1])->assertRedirect('/admin/akun');
        $t = session('tautan')['url'];
        $u = User::where('email', 'sari@contoh.com')->firstOrFail();
        $this->assertSame([5, 2], [$u->target('2026-12')->amount, $u->rubrics()->count()]);
        $this->post('/keluar');
        $token = basename(parse_url($t, PHP_URL_PATH));
        $d = ['token' => $token, 'email' => $u->email, 'password' => 'sandi-baru-1', 'password_confirmation' => 'sandi-baru-1'];
        $this->get($t)->assertOk();
        $this->post('/sandi', $d)->assertRedirect('/masuk');
        $this->post('/sandi', $d)->assertSessionHasErrors('password');
        $this->post('/masuk', ['email' => 'sari@contoh.com', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/masuk', ['email' => 'SARI@contoh.com', 'password' => 'sandi-baru-1'])->assertRedirect('/');
        $this->assertAuthenticatedAs($u);
        $u->update(['active' => false]);
        $this->app['auth']->forgetGuards();
        $this->get('/naskah')->assertRedirect('/masuk');
    }

    public function test_pendaftaran_admin_pertama_hanya_sekali(): void
    {
        $this->get('/mulai')->assertForbidden();
        $url = \App\Http\Controllers\AuthController::tautanMulai();
        $d = ['name' => 'Iki', 'email' => 'iki@contoh.com', 'password' => 'sandi-kuat-1', 'password_confirmation' => 'sandi-kuat-1'];
        $this->get($url)->assertOk();
        $this->post($url, $d)->assertRedirect('/admin/edisi');
        $this->post('/keluar');
        $this->get($url)->assertForbidden();
    }

    public function test_aplikasi_android_menolak_lokasi_tiruan_dan_bisa_diwajibkan(): void
    {
        $u = $this->orang(lain: ['android_only' => true]);
        $admin = $this->orang(['admin']);
        Location::create(['name' => 'Kantor', 'lat' => -6.17, 'lng' => 106.64, 'radius' => 30]);
        $d = ['lat' => -6.17, 'lng' => 106.64, 'akurasi' => 5];
        $this->actingAs($u)->withHeader('User-Agent', self::HP)->postJson('/absen/cek', $d)->assertStatus(422);
        $this->withHeader('User-Agent', self::HP.' RedaksiKoben/1');
        $this->postJson('/absen/cek', $d + ['tiruan' => 1])->assertStatus(422);
        $this->assertSame('Lokasi tiruan ditolak', $admin->notifs()->first()->title);
        $this->postJson('/absen/cek', $d + ['tiruan' => 0])->assertOk();
        $this->postJson('/absen/foto', ['foto' => UploadedFile::fake()->image('w.jpg')])->assertOk();
        $this->assertSame('android', Attendance::first()->source);
    }

    public function test_aplikasi_android_mengambil_notifikasi_dan_mengulang_unggahan(): void
    {
        $this->getJson('/aplikasi/keadaan')->assertExactJson(['masuk' => false]);
        $u = $this->orang();
        $u->notifs()->create(['title' => 'Lama', 'body' => 'x']);
        $akhir = $this->actingAs($u)->getJson('/aplikasi/keadaan?sejak=-1')->assertJson(['masuk' => true, 'notif' => []])->json('akhir');
        $u->notifs()->create(['title' => 'Baru', 'body' => 'y', 'url' => '/naskah']);
        $this->getJson('/aplikasi/keadaan?sejak='.$akhir)->assertJsonCount(1, 'notif')->assertJsonPath('notif.0.judul', 'Baru');

        $a = $u->articles()->create(['rubric_id' => $u->rubrics()->value('rubrics.id')]);
        $k = (string) \Illuminate\Support\Str::uuid();
        foreach ([1, 2] as $_) $this->post("/naskah/{$a->id}/foto", ['foto' => UploadedFile::fake()->image('a.jpg', 1600, 900), 'kunci' => $k])->assertOk();
        $this->assertSame(1, $a->photos()->count());
        $this->get('/android')->assertOk();
    }

    public function test_kamus_koben_dikelola_editor_dan_admin(): void
    {
        $this->actingAs($this->orang())->postJson('/editor/kamus', ['kata' => 'Cibodas'])->assertForbidden();
        $this->actingAs($this->orang(['editor']))->postJson('/editor/kamus', ['kata' => 'Cibodas'])->assertOk();
        $this->postJson('/editor/kamus', ['kata' => 'cibodas'])->assertOk();
        $this->postJson('/editor/kamus', ['kata' => '<b>x</b>'])->assertStatus(422);
        $this->assertDatabaseCount('kamus', 1);
        $this->actingAs($this->orang(['admin']))->get('/admin/pengaturan')->assertSee('cibodas');
        $this->delete('/admin/kamus/cibodas')->assertSessionHas('ok');
        $this->assertDatabaseCount('kamus', 0);
    }

    public function test_posisi_naskah_di_halaman(): void
    {
        $e = $this->edisi();
        $u = $this->orang(['kontributor'], ['Kampung Kita']);
        $ed = $this->orang(['editor']);
        $lay = $this->orang(['layouter']);
        $isi = fn ($a, $x = []) => ['title' => $a->title, 'body' => $a->body, 'rubric_id' => $a->rubric_id] + $x;
        [$a, $b] = [$this->kirimNaskah($u, 'Satu'), $this->kirimNaskah($u, 'Dua')];
        foreach ([$a, $b] as $x) $this->actingAs($ed)->get("/editor/{$x->id}")->assertOk()->assertSee('Second HL');

        // Editor memilih halaman 7 dari rubrik 6-7. Halaman di luar rubrik diabaikan.
        $this->put("/editor/{$a->id}/putuskan", $isi($a, ['aksi' => 'setuju', 'page' => 7, 'position' => 'hl']))->assertRedirect('/editor');
        $this->assertSame([7, 'hl'], [$a->fresh()->pageNo(), $a->fresh()->position]);
        $this->put("/editor/{$b->id}", $isi($b, ['page' => 2, 'position' => 'kiri']));
        $this->assertSame([6, 'kiri'], [$b->fresh()->pageNo(), $b->fresh()->position]);
        $this->put("/editor/{$b->id}", $isi($b, ['page' => 6, 'position' => 'pojok']))->assertSessionHasErrors('position');

        // Simpan otomatis tidak menghapus posisi, dan revisi tetap di tempatnya.
        $this->putJson("/editor/{$b->id}", $isi($b))->assertOk();
        $this->assertSame('kiri', $b->fresh()->position);
        $this->put("/editor/{$b->id}/putuskan", $isi($b, ['aksi' => 'revisi', 'editor_note' => 'x', 'page' => 7, 'position' => 'kanan']));
        $this->actingAs($u)->post("/naskah/{$b->id}/kirim", $this->isi($u, 'Dua'));
        $this->assertSame([7, 'kanan'], [$b->fresh()->pageNo(), $b->fresh()->position]);
        $this->setujui($ed, $b->fresh());

        // Layouter menukar posisi; satu posisi hanya untuk satu naskah.
        $this->actingAs($lay)->post("/layout/naskah/{$b->id}/pindah", ['page' => 7, 'position' => 'hl'])->assertRedirect('/layout?hal=7');
        $this->assertSame(['kanan', 'hl'], [$a->fresh()->position, $b->fresh()->position]);
        $this->get('/layout?hal=7')->assertOk()->assertSee('2/5');
        $z = new \ZipArchive;
        $z->open($this->get('/layout/unduh?hal=7')->baseResponse->getFile()->getPathname());
        $this->assertNotFalse($z->locateName('H07_1-HL_Kampung-Kita_dua/H07_1-HL_Kampung-Kita_dua.docx'));

        // Pindah halaman melepas posisi; cadangan juga.
        $this->post("/layout/naskah/{$b->id}/pindah", ['page' => 6]);
        $this->assertNull($b->fresh()->position);
        $this->actingAs($ed)->post("/editor/{$a->id}/cadangan");
        $this->assertNull($a->fresh()->position);
        $this->actingAs($lay)->post("/layout/naskah/{$a->id}/pindah", ['page' => 1, 'position' => 'bawah']);
        $this->assertSame([1, 'bawah', false], [$a->fresh()->pageNo(), $a->fresh()->position, $a->fresh()->reserve]);
    }

    public function test_admin_mengatur_susunan_halaman(): void
    {
        $e = $this->edisi();
        $u = $this->orang();
        [$ed, $lay, $admin] = [$this->orang(['editor']), $this->orang(['layouter']), $this->orang(['admin'])];
        $slot = fn ($hl, $s, $ki, $ka, $b) => ['slot' => ['hl' => $hl, 'second' => $s, 'kiri' => $ki, 'kanan' => $ka, 'bawah' => $b]];
        [$a, $b] = [$this->setujui($ed, $this->kirimNaskah($u, 'Satu')), $this->setujui($ed, $this->kirimNaskah($u, 'Dua'))];
        $this->actingAs($lay)->post("/layout/naskah/{$a->id}/pindah", ['page' => 5, 'position' => 'bawah']);
        $this->post("/layout/naskah/{$b->id}/pindah", ['page' => 5, 'position' => 'kiri']);
        $this->post('/admin/susunan', ['hal' => 5] + $slot(1, 1, 2, 1, 0))->assertForbidden();

        // Dua kiri, tanpa bawah: naskah di bawah kehilangan posisi, yang di kiri tetap.
        $this->actingAs($admin)->post('/admin/susunan', ['hal' => 5, 'juga' => [7]] + $slot(1, 1, 2, 1, 0))->assertRedirect('/admin/susunan?hal=5');
        $this->assertNull($a->fresh()->position);
        $this->assertSame('Kiri 1', $b->fresh()->positionText());
        $this->assertSame(2, Susunan::jumlah($e->id, 7)['kiri']);
        $this->assertSame(Susunan::BAWAAN, Susunan::jumlah($e->id, 6));

        $this->actingAs($lay)->post("/layout/naskah/{$a->id}/pindah", ['page' => 5, 'position' => 'bawah'])->assertSessionHas('gagal');
        $this->post("/layout/naskah/{$a->id}/pindah", ['page' => 5, 'position' => 'kiri2']);
        $this->assertSame('Kiri 2', $a->fresh()->positionText());
        $this->get('/layout?hal=5')->assertSee('2/5')->assertSee('Kiri 2');
        $this->actingAs($ed)->put("/editor/{$b->id}", ['title' => 'Dua', 'body' => 'x', 'rubric_id' => $b->rubric_id, 'page' => 5, 'position' => 'bawah'])->assertSessionHasErrors('position');

        // Batas dan halaman kosong ditolak. Edisi lama tetap memakai susunannya sendiri.
        $this->actingAs($admin)->post('/admin/susunan', ['hal' => 5] + $slot(1, 1, 9, 1, 0))->assertSessionHasErrors('slot.kiri');
        $this->post('/admin/susunan', ['hal' => 5] + $slot(0, 0, 0, 0, 0))->assertSessionHas('gagal');
        $e->update(['status' => 'selesai']);
        $baru = $this->edisi(47);
        $this->assertSame(2, Susunan::jumlah($baru->id, 5)['kiri']);
        $this->post('/admin/susunan', ['hal' => 5] + $slot(1, 0, 0, 0, 0));
        $this->assertSame([2, 0], [Susunan::jumlah($e->id, 5)['kiri'], Susunan::jumlah($baru->id, 5)['kiri']]);
    }

    public function test_halaman_siap_potong(): void
    {
        $e = $this->edisi();
        $u = $this->orang();
        [$ed, $lay] = [$this->orang(['editor']), $this->orang(['layouter'], lain: ['name' => 'Afri'])];
        [$a, $b] = [$this->setujui($ed, $this->kirimNaskah($u, 'Panjang')), $this->setujui($ed, $this->kirimNaskah($u, 'Pas'))];

        $this->actingAs($ed)->post('/layout/halaman/5/potong', ['naskah' => [$a->id]])->assertForbidden();
        $this->actingAs($lay)->post('/layout/halaman/5/potong', [])->assertSessionHasErrors('naskah');
        $minta = fn () => $this->actingAs($lay)->post('/layout/halaman/5/potong', ['naskah' => [$a->id]]);
        $minta()->assertRedirect('/layout?hal=5');
        $this->assertSame([true, null, 'dilayout'], [$a->fresh()->cut_at !== null, $b->fresh()->cut_at, $b->fresh()->status]);
        $this->get('/layout?hal=5')->assertSee('Siap potong')->assertSee('Sudah dipotong')->assertDontSee('}}', false);

        // Penulis dipanggil ke meja layouter; naskahnya tetap terkunci di aplikasi.
        $n = $u->notifs()->latest('id')->first();
        $this->assertSame('Naskahmu siap dipotong', $n->title);
        $this->assertStringContainsString('meja Afri', $n->body);
        $this->actingAs($u)->get('/')->assertSee('Datang ke meja Afri');
        $this->get("/naskah/{$a->id}")->assertSee('meja Afri');
        $this->putJson("/naskah/{$a->id}", $this->isi($u))->assertStatus(409);
        $this->post("/layout/naskah/{$a->id}/potong", ['aksi' => 'sudah'])->assertForbidden();

        $this->actingAs($lay)->post("/layout/naskah/{$a->id}/potong", ['aksi' => 'sudah'])->assertRedirect('/layout?hal=5');
        $this->assertNull($a->fresh()->cut_at);
        $this->get('/layout?hal=5')->assertDontSee('Menunggu dipotong');
        $this->post("/layout/naskah/{$a->id}/potong", ['aksi' => 'sudah'])->assertSessionHas('gagal');

        // Batal, pindah halaman, dan selesai menggugurkan panggilan.
        $minta(); $this->post("/layout/naskah/{$a->id}/potong", ['aksi' => 'batal']);
        $this->assertSame([null, 'Naskahmu tidak jadi dipotong'], [$a->fresh()->cut_at, $u->notifs()->latest('id')->value('title')]);
        $minta(); $this->post("/layout/naskah/{$a->id}/pindah", ['page' => 5, 'position' => 'hl']); $this->assertNotNull($a->fresh()->cut_at);
        $this->post('/layout/halaman/5', ['aksi' => 'selesai']);
        $this->assertSame([null, 'selesai'], [$a->fresh()->cut_at, $a->fresh()->status]);
        $minta()->assertSessionHas('gagal');
        $this->post('/layout/halaman/5', ['aksi' => 'buka']);
        $minta(); $this->post("/layout/naskah/{$a->id}/pindah", ['page' => 4]); $this->assertNull($a->fresh()->cut_at);
    }

    public function test_semua_halaman_terbuka(): void
    {
        $this->seed(\Database\Seeders\ContohSeeder::class);
        $semua = User::factory()->create(['roles' => ['kontributor', 'editor', 'layouter', 'admin']]);
        $this->actingAs($semua);
        $id = Article::where('status', 'terkirim')->value('id');
        foreach (['/', '/absen', '/absensi', '/naskah', '/link-berita', '/performa', '/notifikasi', '/editor', '/editor?status=semua', "/editor/$id", '/layout', '/admin', '/admin/akun', '/admin/akun/baru', '/admin/akun/'.$semua->id, '/admin/rubrik', '/admin/susunan', '/admin/titik', '/admin/edisi', '/admin/absensi', '/admin/rekap', '/admin/pengaturan'] as $x) $this->get($x)->assertOk();
        $rina = User::where('name', 'Rina Amalia')->first();
        foreach ($rina->articles as $a) $this->actingAs($rina)->get('/naskah/'.$a->id)->assertOk();
    }
}
