<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Attendance;
use App\Models\Edition;
use App\Models\Leave;
use App\Models\Location;
use App\Models\Rubric;
use App\Models\Target;
use App\Models\User;
use App\Support\Kehadiran;
use Illuminate\Database\Seeder;

class ContohSeeder extends Seeder
{
    public function run(): void
    {
        $buat = fn ($n, $e, $r) => User::create(['name' => $n, 'email' => "$e@contoh.test", 'password' => 'contoh-koben', 'roles' => $r, 'work_days' => in_array('kontributor', $r) ? [1, 2, 3, 4, 5] : [], 'start_date' => now()->subMonths(3)->startOfMonth(), 'active' => true]);
        $buat('Admin Contoh', 'admin', ['admin']);
        $editor = $buat('Lina Hartati', 'editor', ['editor']);
        $loc = Location::create(['name' => 'Kantor Koben', 'lat' => -6.1702, 'lng' => 106.6403, 'radius' => 30]);
        $dl = now()->isWednesday() ? now()->setTime(17, 0) : now()->next('Wednesday')->setTime(17, 0);
        $e = Edition::create(['number' => 46, 'deadline' => $dl]);
        $rubrik = Rubric::pluck('id', 'name');
        $judul = ['Bank sampah RW 05 Cibodas', 'Kopi rumahan tepi Cisadane', 'Posyandu remaja Karawaci', 'Gotong royong bersihkan parit', 'Kuliner malam Pasar Lama', 'Taman baca warga Periuk', 'Beasiswa santri dibuka lagi', 'Uji coba parkir digital Pasar Anyar', 'Turnamen futsal antar kelurahan'];
        foreach ([['Rina Amalia', 'rina', ['Kampung Kita', 'Wisata & Usaha'], ['kontributor']], ['Fajar Nugroho', 'fajar', ['Smart City'], ['kontributor', 'layouter']], ['Dewi Lestari', 'dewi', ['Tangerang Cerdas', 'Waniga'], ['kontributor']], ['Bagas Pratama', 'bagas', ['HL', 'Fokus'], ['kontributor']]] as $i => [$n, $em, $r, $p]) {
            $u = $buat($n, $em, $p);
            $u->rubrics()->sync(collect($r)->map(fn ($x) => $rubrik[$x]));
            Target::create(['user_id' => $u->id, 'month' => now()->subMonths(3)->format('Y-m'), 'amount' => $i === 1 ? 4 : 8, 'reserve' => 2]);
            for ($d = now()->subDays(40); $d->lt(today()); $d->addDay()) {
                if ($d->isWeekend() || ($d->day + $i) % 9 === 0) continue;
                Attendance::create(['user_id' => $u->id, 'date' => $d->toDateString(), 'status' => 'hadir', 'checked_at' => $d->copy()->setTime(8 + ($d->day + $i) % 5, 12), 'location_id' => $loc->id, 'location_name' => $loc->name, 'accuracy' => 9, 'distance' => 5 + $d->day % 20]);
            }
            foreach (['revisi', 'siap', 'terkirim', 'siap', 'draf'] as $j => $st) {
                $t = now()->subDays($j)->subHours(3 + $i);
                $a = Article::create(['user_id' => $u->id, 'rubric_id' => $rubrik[$r[$j % count($r)]], 'edition_id' => $st === 'draf' ? null : $e->id, 'title' => $judul[($i * 2 + $j) % 9], 'body' => "Setiap Sabtu pagi, warga membawa botol, kardus, dan minyak jelantah ke pos ronda. Di sana, sampah di timbang lalu dicatat sebagai tabungan.\n\nHasilnya dipakai untuk membeli alat kebersihan dan kebutuhan posyandu.\n\nWarga berharap jadwalnya ditambah menjadi dua kali sebulan.", 'status' => $st, 'first_submitted_at' => $st === 'draf' ? null : $t, 'submitted_at' => $st === 'draf' ? null : $t, 'editor_note' => $st === 'revisi' ? 'Tambahkan jumlah warga yang ikut dan kutipan dari pengurus RW.' : null, 'editor_id' => in_array($st, ['revisi', 'siap']) ? $editor->id : null, 'approved_at' => $st === 'siap' ? $t : null, 'content_changed_at' => $t, 'news_url' => $st === 'siap' && $j === 1 ? "https://kobennews.id/contoh-$i/" : null, 'reserve' => $j === 3]);
                if ($st !== 'draf') $a->versions()->create(['user_id' => $u->id, 'kind' => 'kirim', 'title' => $a->title, 'body' => $a->body]);
            }
        }
        Leave::create(['user_id' => $u->id, 'type' => 'izin', 'from' => today()->addDays(2), 'to' => today()->addDays(2), 'reason' => 'Acara keluarga']);
        Kehadiran::hariIni($u);
    }
}
