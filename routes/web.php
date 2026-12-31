<?php

use App\Http\Controllers\AbsenController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AplikasiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\LayoutController;
use App\Http\Controllers\NaskahController;
use App\Http\Controllers\NotifController;
use App\Http\Controllers\PerformaController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'form'])->name('login');
    Route::post('/masuk', [AuthController::class, 'masuk']);
    Route::get('/lupa-sandi', [AuthController::class, 'lupa']);
    Route::post('/lupa-sandi', [AuthController::class, 'kirimLupa'])->middleware('throttle:5,10');
    Route::get('/mulai', [AuthController::class, 'mulai'])->name('mulai');
    Route::post('/mulai', [AuthController::class, 'simpanMulai'])->middleware('throttle:10,10');
});
Route::get('/sandi/{token}', [AuthController::class, 'sandi']);
Route::post('/sandi', [AuthController::class, 'simpanSandi'])->middleware('throttle:10,10');
Route::get('/notif/terbaru', [NotifController::class, 'terbaru']);
Route::get('/aplikasi/keadaan', [AplikasiController::class, 'keadaan'])->middleware('throttle:60,1');
Route::get('/android', [AplikasiController::class, 'halaman']);

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'keluar']);
    Route::get('/', [BerandaController::class, 'index']);
    Route::get('/notifikasi', [NotifController::class, 'index']);
    Route::post('/notif/langganan', [NotifController::class, 'langganan']);
    Route::get('/absen/{a}/foto', [AbsenController::class, 'lihatFoto'])->whereNumber('a');
    Route::get('/izin/{l}/lampiran', [AbsenController::class, 'lampiran']);
    Route::get('/foto/{p}', [NaskahController::class, 'lihatFoto']);

    Route::middleware('peran:'.implode(',', App\Models\User::ABSEN))->group(function () {
        Route::get('/absen', [AbsenController::class, 'masuk']);
        Route::post('/absen/cek', [AbsenController::class, 'cek'])->middleware('throttle:30,1');
        Route::post('/absen/gagal', [AbsenController::class, 'gagal'])->middleware('throttle:30,1');
        Route::post('/absen/foto', [AbsenController::class, 'foto'])->middleware('throttle:15,1');
        Route::get('/absensi', [AbsenController::class, 'index']);
        Route::post('/izin', [AbsenController::class, 'izin']);
    });

    Route::middleware('peran:kontributor')->group(function () {
        Route::get('/naskah', [NaskahController::class, 'index']);
        Route::post('/naskah', [NaskahController::class, 'baru']);
        Route::get('/naskah/{a}', [NaskahController::class, 'buka'])->whereNumber('a');
        Route::put('/naskah/{a}', [NaskahController::class, 'simpan']);
        Route::post('/naskah/{a}/kirim', [NaskahController::class, 'kirim']);
        Route::delete('/naskah/{a}', [NaskahController::class, 'hapus']);
        Route::post('/naskah/{a}/foto', [NaskahController::class, 'unggah']);
        Route::put('/foto/{p}', [NaskahController::class, 'ubahFoto']);
        Route::delete('/foto/{p}', [NaskahController::class, 'hapusFoto']);
        Route::get('/link-berita', [NaskahController::class, 'link']);
        Route::post('/naskah/{a}/link', [NaskahController::class, 'simpanLink'])->middleware('throttle:20,1');
        Route::get('/performa', [PerformaController::class, 'index']);
    });

    Route::middleware('peran:editor,admin')->prefix('editor')->group(function () {
        Route::get('/', [EditorController::class, 'index']);
        Route::post('/kamus', [EditorController::class, 'tambahKamus'])->middleware('throttle:60,1');
        Route::get('/{a}', [EditorController::class, 'buka'])->whereNumber('a');
        Route::put('/{a}', [EditorController::class, 'simpan']);
        Route::match(['post', 'put'], '/{a}/putuskan', [EditorController::class, 'putuskan']);
        Route::post('/{a}/ambil', [EditorController::class, 'ambil']);
        Route::post('/{a}/cadangan', [EditorController::class, 'cadangan']);
    });

    Route::get('/layout/unduh', [LayoutController::class, 'unduh'])->middleware('peran:editor,layouter,admin');
    Route::middleware('peran:layouter,admin')->prefix('layout')->group(function () {
        Route::get('/', [LayoutController::class, 'index']);
        Route::post('/halaman/{hal}', [LayoutController::class, 'halaman'])->whereNumber('hal');
        Route::post('/halaman/{hal}/potong', [LayoutController::class, 'potong'])->whereNumber('hal');
        Route::post('/naskah/{a}/potong', [LayoutController::class, 'beresPotong']);
        Route::post('/naskah/{a}/pindah', [LayoutController::class, 'pindah']);
        Route::post('/naskah/{a}/kembalikan', [LayoutController::class, 'kembalikan']);
        Route::post('/selesaikan', [LayoutController::class, 'selesaikan']);
    });

    Route::middleware('peran:admin')->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'index']);
        Route::post('/ingatkan', [AdminController::class, 'ingatkan'])->middleware('throttle:6,1');
        Route::get('/akun', [AdminController::class, 'akun']);
        Route::get('/akun/baru', [AdminController::class, 'formAkun']);
        Route::get('/akun/{u}', [AdminController::class, 'formAkun']);
        Route::post('/akun', [AdminController::class, 'simpanAkun']);
        Route::put('/akun/{u}', [AdminController::class, 'simpanAkun']);
        Route::post('/akun/{u}/tautan', [AdminController::class, 'tautan']);
        Route::get('/susunan', [AdminController::class, 'susunan']);
        Route::post('/susunan', [AdminController::class, 'simpanSusunan']);
        Route::get('/rubrik', [AdminController::class, 'rubrik']);
        Route::post('/rubrik', [AdminController::class, 'simpanRubrik']);
        Route::put('/rubrik/{x}', [AdminController::class, 'simpanRubrik']);
        Route::get('/titik', [AdminController::class, 'titik']);
        Route::post('/titik', [AdminController::class, 'simpanTitik']);
        Route::put('/titik/{x}', [AdminController::class, 'simpanTitik']);
        Route::get('/edisi', [AdminController::class, 'edisi']);
        Route::post('/edisi', [AdminController::class, 'simpanEdisi']);
        Route::put('/edisi/{x}', [AdminController::class, 'simpanEdisi']);
        Route::post('/edisi/{x}/buka', [AdminController::class, 'bukaEdisi']);
        Route::get('/absensi', [AdminController::class, 'absensi']);
        Route::post('/absensi/{u}', [AdminController::class, 'koreksi']);
        Route::post('/izin/{l}', [AdminController::class, 'putusIzin']);
        Route::post('/libur', [AdminController::class, 'simpanLibur']);
        Route::delete('/libur/{x}', [AdminController::class, 'hapusLibur']);
        Route::get('/rekap', [AdminController::class, 'rekap']);
        Route::post('/rekap/kunci', [AdminController::class, 'kunci']);
        Route::get('/rekap/unduh', [AdminController::class, 'unduhRekap']);
        Route::get('/pengaturan', [AdminController::class, 'pengaturan']);
        Route::post('/pengaturan', [AdminController::class, 'simpanPengaturan']);
        Route::delete('/kamus/{kata}', [AdminController::class, 'hapusKamus']);
    });
});
