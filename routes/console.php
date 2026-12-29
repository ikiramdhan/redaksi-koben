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

Schedule::command('koben:pengingat')->everyMinute()->withoutOverlapping(10);
Schedule::command('koben:hapus-foto')->dailyAt('02:10');
Schedule::command('koben:cadangkan')->dailyAt('02:30');
