<?php

use App\Http\Controllers\AuthController;
use App\Models\Attendance;
use App\Models\User;
use App\Support\Pengingat;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('koben:mulai', function () {
    if (User::whereJsonContains('roles', 'admin')->exists()) return $this->error('Admin sudah ada.');
    $this->line(AuthController::tautanMulai());
})->purpose('Membuat tautan pendaftaran admin pertama (berlaku 3 hari)');

Artisan::command('koben:pengingat', fn () => $this->line(implode(', ', Pengingat::jalankan()) ?: 'tidak ada'))->purpose('Mengirim pengingat deadline yang sudah waktunya');

Artisan::command('koben:hapus-foto', function () {
    foreach (Attendance::whereNotNull('photo')->where('date', '<', today()->subDays(90))->cursor() as $a) {
        Storage::delete($a->photo);
        $a->update(['photo' => null]);
    }
})->purpose('Menghapus foto absen yang lebih tua dari 90 hari');

Artisan::command('koben:cadangkan', function () {
    $c = config('database.connections.mysql');
    if (config('database.default') !== 'mysql') return;
    $dir = storage_path('app/cadangan');
    @mkdir($dir, 0700, true);
    $f = $dir.'/db-'.now()->format('Y-m-d').'.sql.gz';
    $p = Illuminate\Support\Facades\Process::env(['MYSQL_PWD' => $c['password']])->timeout(300)
        ->run(['mysqldump', '--single-transaction', '--no-tablespaces', '-h', $c['host'], '-P', (string) $c['port'], '-u', $c['username'], $c['database']]);
    if (! $p->successful()) { report(new RuntimeException('Cadangan database gagal: '.$p->errorOutput())); return 1; }
    file_put_contents($f, gzencode($p->output(), 6));
    chmod($f, 0600);
    foreach (glob($dir.'/db-*.sql.gz') as $x) if (filemtime($x) < now()->subDays(14)->timestamp) unlink($x);
})->purpose('Mencadangkan database, disimpan 14 hari');

Artisan::command('koben:email', function () {
    [$dari, $sandi, $uji] = [getenv('KOBEN_EMAIL'), getenv('KOBEN_SANDI'), getenv('KOBEN_UJI')];
    if (! $sandi || ! filter_var($dari, FILTER_VALIDATE_EMAIL) || ! filter_var($uji, FILTER_VALIDATE_EMAIL)) {
        $this->error('Alamat email atau kata sandi belum benar. Jalankan lagi: bash email.sh');

        return 1;
    }
    // Uji dulu. Pengaturan baru disimpan hanya kalau emailnya benar-benar terkirim.
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.username' => $dari, 'mail.mailers.smtp.password' => $sandi, 'mail.mailers.smtp.timeout' => 20, 'mail.from.address' => $dari]);
    app('mail.manager')->forgetMailers();
    try {
        Illuminate\Support\Facades\Mail::to($uji)->send(new App\Mail\Pemberitahuan('Email Redaksi Koben sudah aktif', 'Ini email percobaan. Notifikasi naskah, izin, dan pengingat deadline sekarang ikut dikirim lewat email.', url('/')));
    } catch (Throwable $e) {
        $this->error('Email belum terkirim, jadi tidak ada yang diubah. Periksa kata sandi mailbox-nya, lalu coba lagi.');
        $this->line(mb_substr(str_replace($sandi, '***', $e->getMessage()), 0, 200));

        return 1;
    }
    $f = base_path('.env');
    $isi = file_get_contents($f);
    foreach (['MAIL_MAILER' => 'smtp', 'MAIL_USERNAME' => $dari, 'MAIL_PASSWORD' => $sandi, 'MAIL_FROM_ADDRESS' => $dari] as $k => $v) {
        $baris = $k.'="'.addcslashes($v, '\\"$').'"';
        $isi = preg_replace_callback('/^'.$k.'=.*$/m', fn () => $baris, $isi, 1, $n);
        if (! $n) $isi = rtrim($isi)."\n".$baris."\n";
    }
    file_put_contents($f, $isi, LOCK_EX);
    $this->call('config:cache');
    $this->info('Email aktif. Cek kotak masuk '.$uji.', termasuk folder spam.');
})->purpose('Menguji lalu menyimpan pengaturan email, dipanggil dari email.sh');

Schedule::command('koben:pengingat')->everyMinute()->withoutOverlapping(10);
Schedule::command('koben:hapus-foto')->dailyAt('02:10');
Schedule::command('koben:cadangkan')->dailyAt('02:30');
