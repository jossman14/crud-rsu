# Audit keamanan (ringkasan)

Desember 2026. Cakupan: kode aplikasi, dependensi, riwayat git, dan uji perilaku terhadap
instans lokal. Tidak ada pengujian terhadap server produksi. Ringkasan ini sengaja tidak
memuat langkah serangan, karena instalasi lama mungkin masih berjalan.

**Bila Anda menjalankan versi sebelum pembaruan ini, anggap data pasien di instalasi itu
pernah terbuka, perbarui segera, dan ikuti bagian "Tindakan pemilik" di bawah.**

## Sebelum dan sesudah

| Pemeriksaan | Sebelum | Sesudah |
|---|---|---|
| Kerentanan dependensi (osv-scanner) | 339 (18 Critical, 132 High, 155 Medium, 27 Low, 7 tanpa level) | 0 |
| `composer audit` | tidak dijalankan (instalasi gagal di PHP 8.4) | tidak ada advisory |
| gitleaks, seluruh riwayat (19 commit lama) | tidak ada temuan | tidak ada temuan di berkas terlacak |
| semgrep | 1 temuan (hash contoh bawaan kerangka, positif palsu) | tidak ada temuan |
| Uji kotak hitam (6 perilaku akses dan pendaftaran) | 1 lulus, 5 gagal | 6 lulus |

## Temuan aplikasi

| Level | Temuan | Status | Tes regresi |
|---|---|---|---|
| Critical | API dapat diakses tanpa login | diperbaiki: Sanctum, token berkedaluwarsa, hak per peran | `AksesTest` |
| Critical | Dependensi dengan advisory kritis, kerangka sudah tidak didukung | diperbaiki: Laravel 13, PHP 8.4 | CI `composer audit` |
| High | Siapa pun bisa membuat akun dan langsung mendapat akses staf penuh | diperbaiki: pendaftaran akun hanya admin, empat peran | `AksesTest` |
| High | Halaman publik menampilkan data pribadi pasien | diperbaiki: hanya nomor, poli, status | `PendaftaranTest` |
| High | Isian formulir disimpan tanpa daftar kolom dan hampir tanpa validasi | diperbaiki: `fillable` dan validasi per isian | `PendaftaranTest`, `DataTest` |
| High | Seeder lama membuat akun dengan sandi bawaan | diperbaiki: seeder dihapus, sandi bawaan ditolak saat masuk | `AksesTest`, `PerintahTest` |
| High | Data pasien dikirim ke layanan suara pihak ketiga | diperbaiki: suara peramban, hanya nomor dan poli | tinjauan kode |
| Medium | Halaman hasil pendaftaran bisa menampilkan data pendaftar lain | diperbaiki: tiket terikat sesi | `PendaftaranTest` |
| Medium | Pendaftaran publik tanpa batas laju | diperbaiki: batas per alamat IP | `PendaftaranTest` |
| Medium | Perubahan data pasien tidak tercatat | diperbaiki: log audit tanpa isi data | `DataTest` |
| Medium | Tautan atur ulang sandi tidak dipatok ke `APP_URL` | diperbaiki | `PerintahTest` |
| Medium | Skrip dari CDN pihak ketiga, tanpa header keamanan | diperbaiki: aset lokal, CSP dan header lain | `AksesTest` |
| Low | Sesi lama tetap berlaku setelah sandi diganti | diperbaiki | `PerintahTest` |

Tidak ada temuan Critical atau High terkonfirmasi yang tersisa di kode saat audit ulang.
Audit ulang dilakukan oleh pihak yang sama dengan yang memperbaiki, bukan peninjau independen.

## Tindakan pemilik untuk instalasi yang sudah berjalan

1. Cadangkan basis data, lalu ikuti langkah peningkatan di `README.md`.
2. Ganti sandi semua akun (`php artisan akun:sandi`) dan hapus akun yang tidak dikenal.
   Periksa terutama akun yang mendaftar sendiri.
3. Beri peran hanya kepada akun yang memang milik staf (`php artisan akun:peran`).
4. Layani lewat HTTPS dan setel `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false`,
   serta `APP_URL` yang benar.
5. Tinjau log server untuk akses `/api/` dari alamat yang tidak dikenal. Bila ada, ikuti
   kewajiban pemberitahuan kebocoran data pribadi (UU PDP).

## Risiko tersisa

- Pendaftaran publik masih bisa diisi data palsu dalam batas laju. Di balik reverse proxy,
  semua pengunjung terhitung satu IP kecuali `trustProxies` diatur.
- Pembacaan data pasien tidak dicatat, hanya perubahan.
- Tidak ada verifikasi dua langkah.
- Data pasien tidak dienkripsi di tingkat kolom.
- Riwayat git masih memuat tema dan aset lama (periksa lisensinya bila riwayat tetap publik).
- Diuji dengan SQLite dan MariaDB 11, termasuk peningkatan dari skema lama tiruan. MySQL 5.7/8 belum diuji.
