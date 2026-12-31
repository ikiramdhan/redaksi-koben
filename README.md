# Redaksi Koben

Aplikasi kontributor Koran Kota Benteng: absensi berbasis lokasi, naskah, layout, dan performa bulanan.
Laravel 12, MySQL, PWA. Alamat: https://redaksi.kobennews.id

## Peran

Satu akun boleh memegang beberapa peran.

| Peran | Yang dikerjakan |
| --- | --- |
| Kontributor | Absen (lokasi dan foto wajah), izin, tulis naskah, lampirkan link berita, lihat performa |
| Editor | Antrean naskah, koreksi, setujui, minta revisi, tolak, cadangan |
| Layouter | Papan 12 halaman, unduh paket ZIP, selesaikan edisi |
| Admin | Akun, target, rubrik, titik absen, edisi, izin, koreksi absensi, rekap, pengaturan |

## Update di server

```
git pull && bash deploy.sh
```

## Pasang pertama kali di server

1. Clone repo ke folder `redaksi`. Subdomain diarahkan ke `redaksi/public`.
2. `cp .env.example .env`, isi `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
3. `bash deploy.sh`, lalu `php artisan key:generate`, lalu `php artisan optimize`.
4. `php artisan koben:mulai` menampilkan tautan pendaftaran admin pertama (berlaku 3 hari, hanya selama belum ada admin).
5. Cron tiap menit: `php ~/domains/kobennews.id/public_html/redaksi/artisan schedule:run`

Setelah masuk sebagai admin: isi nomor edisi, titik absen, lalu akun.

## Coba di komputer sendiri

```
composer install
cp .env.example .env        # APP_ENV=local, isi database, hapus baris SESSION_SECURE_COOKIE
php artisan key:generate
php artisan migrate --seed  # data contoh
php artisan serve
```

Akun contoh: `admin@contoh.test`, `editor@contoh.test`, `rina@contoh.test`, `fajar@contoh.test` (kontributor dan layouter). Kata sandinya `contoh-koben`.
Tes: `php artisan test`.

## Yang berjalan otomatis

- `koben:pengingat` tiap menit: pengingat deadline H-2 (Jumat kalau jatuh di akhir pekan), H-1, hari-H, dan daftar yang belum mengirim.
- `koben:hapus-foto` tiap malam: foto absen lebih dari 90 hari.
- `koben:cadangkan` tiap malam: cadangan database 14 hari terakhir di `storage/app/cadangan`.

Alpha tidak butuh tugas otomatis. Statusnya dihitung dari hari wajib, absen, izin, dan hari libur.

## Pemeriksa ejaan

Ruang koreksi editor memeriksa typo di perangkat editor, tanpa layanan luar. Berkasnya di `public/ejaan`: `aturan.js` (aturan dan daftar bentuk baku, bisa ditambah), kamus hunspell-id (LGPL-3.0, lihat `LISENSI-kamus.txt`), nspell (MIT), dan `umum.txt` (kata lazim, dari FrequencyWords, CC BY-SA 4.0).
Nama dan istilah yang dimasukkan editor tersimpan di tabel `kamus` dan bisa dihapus admin di Pengaturan.

## Catatan

- Foto dan naskah disimpan di `storage/app/private`, hanya terbuka untuk peran yang berhak.
- PWA tidak bisa mendeteksi GPS palsu secara andal. Koordinat, akurasi, jarak, dan foto disimpan supaya admin bisa memeriksa.
- Email diaktifkan dengan `bash email.sh` di server. Sebelum itu, tautan kata sandi disalin dari menu Akun.

## Aplikasi Android

Kode di folder `android/`, dibangun otomatis oleh GitHub Actions tiap ada perubahan di folder itu. Isinya WebView ke situs ini ditambah lokasi langsung dari ponsel (lokasi tiruan ditolak), antrean unggah foto, dan notifikasi tiap 15 menit.

Merilis versi baru: naikkan `kode` dan `versi` di `android/versi.properties`, lalu push. Kalau secret `KUNCI_APK` (isi: `sandi:berkas-p12-dalam-base64`) sudah dipasang di GitHub, APK ditandatangani dan masuk ke `public/unduh/` sendiri; tinggal deploy. Tanpa secret itu, APK mentah ada di rilis `android-mentah` dan harus ditandatangani manual dengan kunci yang sama.

Kunci tanda tangan tidak boleh masuk repo. Kalau hilang, versi baru tidak bisa dipasang menimpa versi lama.

## Posisi naskah

Bawaannya tiap halaman punya lima posisi: HL, Second HL, Kiri, Kanan, dan Bawah. Admin mengatur jumlahnya per halaman di `/admin/susunan` (`App\\Support\\Susunan`), berlaku mulai edisi yang terbuka. Editor memilihnya saat memeriksa, layouter bisa mengubahnya di papan layout. Satu posisi untuk satu naskah; kalau sudah terisi, keduanya bertukar tempat.

## Siap potong

Layouter menandai naskah yang melebihi kolom lewat "Layout jadi, siap potong". Penulisnya dipanggil lewat notifikasi dan memotong langsung di InDesign di meja layouter, lalu layouter menekan "Sudah dipotong". Status halaman dihitung dari `articles.cut_at`. Teks di aplikasi tidak ikut berubah.
