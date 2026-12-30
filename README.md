# Antrean RSU

Administrasi rumah sakit atau klinik kecil: pendaftaran pasien mandiri dengan nomor antrean,
antrean aktif dan selesai, data pasien, dokter, perawat, poli, spesialisasi, ruang, sif,
rawat inap, dan pembayaran. Antarmuka berbahasa Indonesia.

Aplikasi ini hanya administrasi. Tidak ada diagnosis atau saran medis, dan belum terhubung
ke BPJS Kesehatan atau SATUSEHAT (keduanya bisa dikembangkan kemudian).

## Kebutuhan

- PHP 8.4.1 atau lebih baru dengan ekstensi bawaan Laravel (`mbstring`, `openssl`, `pdo`,
  `pdo_sqlite` atau `pdo_mysql`)
- Composer 2
- SQLite atau MariaDB 11 (keduanya diuji); MySQL seharusnya sama, tetapi belum diuji

Tidak perlu Node.js. CSS, JavaScript, dan font ada di `public/`.

## Menjalankan di komputer sendiri

```bash
composer install
cp .env.example .env                            # lalu setel APP_ENV=local di .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan akun:buat anda@contoh.test          # akun admin pertama, sandi ditanyakan
php artisan serve
```

Buka http://127.0.0.1:8000 untuk pendaftaran pasien dan `/login` untuk staf.
Data karangan untuk mencoba: `php artisan db:seed --class=DataContohSeeder`.

## Pengaturan (`.env`)

| Variabel | Keterangan |
|---|---|
| `APP_KEY` | wajib; jangan diganti pada instalasi yang sudah berjalan |
| `APP_URL` | alamat resmi aplikasi; dipakai di tautan atur ulang sandi |
| `APP_ENV`, `APP_DEBUG` | `production` dan `false` di server |
| `APP_TIMEZONE` | bawaan `Asia/Jakarta`; menentukan "hari ini" untuk antrean |
| `DB_*` | basis data |
| `SESSION_SECURE_COOKIE` | `true` bila memakai HTTPS |
| `MAIL_*` | pengiriman tautan atur ulang sandi; `log` berarti tidak dikirim |

Web server harus menunjuk ke folder `public/`.

## Akun, peran, dan token

Tidak ada akun bawaan. Admin membuat akun lain lewat menu akun atau perintah di server.

| Peran | Akses |
|---|---|
| `admin` | semua, termasuk akun, data induk, hapus pasien, dan log audit |
| `petugas` | pendaftaran dan antrean, data pasien, rawat inap |
| `medis` | data pasien dan antrean, catatan obat, rawat inap |
| `kasir` | pembayaran |

Semua staf dapat melihat data dokter, perawat, poli, ruang, dan sif.

```bash
php artisan akun:buat email@contoh.test --peran=petugas
php artisan akun:peran email@contoh.test kasir     # "tanpa" mencabut akses
php artisan akun:sandi email@contoh.test
php artisan api:token email@contoh.test --hari=30  # ditampilkan sekali, maksimal 365 hari
php artisan api:cabut email@contoh.test
```

## API

Semua rute `/api/*` memerlukan `Authorization: Bearer <token>` dan mengikuti peran pemilik
token. Sumber: `data`, `daftar`, `dokter`, `perawat`, `ruang`, `shift`, `inap`, `bayar`,
masing-masing `GET /api/{sumber}`, `GET /api/{sumber}/{id}`, `POST /api/{sumber}`,
`PUT /api/{sumber}/{id}`, `DELETE /api/{sumber}/{id}`.

**Perubahan yang memutus klien lama:** permintaan tanpa token sekarang ditolak (401).

## Meningkatkan instalasi lama (Laravel 5.8)

1. Cadangkan basis data dan berkas `.env`. Coba dulu pada salinan basis data.
2. Pasang PHP 8.4, ambil kode ini, jalankan `composer install --no-dev --optimize-autoloader`.
3. Pertahankan `.env` lama (terutama `APP_KEY` dan `DB_*`); setel `APP_URL`, `APP_DEBUG=false`,
   dan ubah `APP_NAME` bila masih `Laravel`.
4. `php artisan migrate --force`. Migrasi hanya menambah tabel dan kolom; tidak menghapus data.
   Nomor antrean lama yang kembar dibiarkan apa adanya.
5. Akun lama belum punya peran, jadi belum bisa membuka apa pun. Beri peran satu per satu
   dengan `php artisan akun:peran`, dan ganti sandinya.
6. Baca [docs/SECURITY_AUDIT.md](docs/SECURITY_AUDIT.md).

## Tes

```bash
composer install
cp .env.example .env && php artisan key:generate   # sekali saja, bila belum ada
vendor/bin/pint --test
php artisan test                                   # SQLite di memori
```

CI menjalankan hal yang sama ditambah `composer audit`. Tidak ada langkah deploy.

## Susunan

| Lokasi | Isi |
|---|---|
| `app/Http/Controllers/PublikController.php` | halaman pendaftaran dan papan antrean publik |
| `app/Http/Controllers/DataController.php` | CRUD bersama untuk halaman web dan API |
| `app/Pasien.php` | pemberian nomor antrean (unik per tanggal kunjungan) |
| `app/Providers/AppServiceProvider.php` | peta hak per peran |
| `app/Diaudit.php`, `app/LogAudit.php` | log perubahan data pasien (hanya nama kolom) |
| `resources/views`, `public/css`, `public/js` | antarmuka tanpa langkah build |
| `database/migrations` | skema lama dan penyesuaiannya |

Font: Atkinson Hyperlegible Next, lisensi OFL di `public/fonts/LICENSE-atkinson.txt`.
