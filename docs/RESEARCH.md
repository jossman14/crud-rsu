# Riset pembanding

Dibaca 30 Desember 2026 lewat GitHub API. Lisensi adalah hasil deteksi SPDX dari GitHub
(`NOASSERTION` = ada berkas lisensi yang tidak dikenali, "tidak ada" = tidak terdeteksi).
Temuan hanya berasal dari berkas yang disebut. Tidak ada kode yang disalin; dari proyek
GPL dan proyek tanpa lisensi hanya diambil gagasan.

Keputusan: **dipakai** (dependensi, berkas, atau pola yang diterapkan), **ide** (gagasan saja),
**tidak** (tidak dipakai).

## Antrean klinik dan rumah sakit

| Repositori | Lisensi | Temuan (berkas yang dibaca) | Keputusan |
|---|---|---|---|
| https://github.com/Ryon-cpu/Antrian_Klinik_Laravel | tidak ada | Migrasi antrean memberi `unique(visit_date, queue_number)`; `QueueController.php` mengunci baris saat memanggil. | ide: batas unik di database. Di sini dipakai kolom kunci terpisah agar data ganda lama tidak menggagalkan migrasi. |
| https://github.com/mdiksann/hospital-queue | tidak ada | `QueueController.php` mengambil nomor terakhir dengan `lockForUpdate` di dalam transaksi; `routes/api.php` memisahkan rute publik dari rute `auth:admin`. | ide: transaksi saat memberi nomor, ditambah batas unik dan ulang, karena kunci baris tidak melindungi baris yang belum ada. |
| https://github.com/Suwito09/Sistem-Antrian-Klinik | MIT | `QueueService.php` mengunci baris poli sebelum mengambil nomor; nomor urut per poli per hari; satu antrean aktif per pasien. | ide. Penomoran tetap per tanggal kunjungan seperti aplikasi lama. |
| https://github.com/Constanvel/backoffice--Hytrack | tidak ada | `QueueService.php` mengunci pasien dan dokter dalam transaksi; status antrean hanya boleh maju lewat `canBecome`. | ide: status bertahap butuh perubahan model data, belum diperlukan. |
| https://github.com/Ardyshaz/1StopQMS-PPD-UNIVERSAL | MIT | Komentar `QueueService.php`: transaksi SQLite bisa tertunda walau ada `transaction_mode`; `display.blade.php` memakai `aria-live` untuk nomor yang dipanggil. | ide: tidak mengandalkan kunci baris di SQLite; `aria-live` pada nomor yang sedang dilayani. |
| https://github.com/gaureshpai/easpataal | MIT | `schema.prisma` punya peran dan loket per pengguna; `token-queue-actions.ts` memakai status menunggu, dipanggil, dilayani, selesai, batal. | ide untuk pengembangan lanjutan. |
| https://github.com/KenAlupit/MediQueue | MIT | `NewPatientActivity.kt`: formulir pasien baru Android dengan pemilih kode negara. | tidak: platform berbeda. |
| https://github.com/rikyperdana/simrs | tidak ada | `development/queue.js` membuat nomor antrean dari penghitung di `localStorage` peramban. | tidak: nomor harus dibuat server. |
| https://github.com/Bahmni/openmrs-module-appointments | NOASSERTION | `AppointmentStatus.java`: status berurutan dari permintaan, terjadwal, datang, sampai selesai. | ide. |
| https://github.com/snupod/Medical | NOASSERTION | `monitor.tsx`: layar antrean membacakan nomor dengan `speechSynthesis`, dengan templat tanpa nama pasien bila nama tidak ada; SSE dengan polling cadangan. | ide: yang dibacakan hanya nomor dan poli; penyegaran berkala tanpa SSE. |

## SIMRS dan rekam medis terbuka

| Repositori | Lisensi | Temuan (berkas yang dibaca) | Keputusan |
|---|---|---|---|
| https://github.com/openemr/openemr | GPL-3.0 | `EventAuditLogger.php`: setiap peristiwa membawa pengguna dan id pasien; login gagal ikut dicatat. | ide saja (GPL): log menyimpan pengguna dan id data. |
| https://github.com/openmrs/openmrs-core | NOASSERTION | `BaseOpenmrsData.java`: `creator`, `changedBy`, dan `voided` menggantikan hapus permanen. | ide: hapus lunak yang sudah ada dipertahankan. |
| https://github.com/mas-elkhanza/SIMRS-Khanza | tidak ada | `DlgReg.java`: registrasi per dokter dihitung di klien desktop, dan baris registrasi bisa dihapus permanen. | tidak. |
| https://github.com/basoro/mlite | GPL-3.0 | `plugins/anjungan/Site.php`: nomor loket = `MAX` nomor hari itu per jenis; layar terpisah per loket dan poli. | ide saja (GPL). |
| https://github.com/ahmadfauzirahman99/simrs-api | MIT | `routes/api.php` mendaftarkan rute token SATUSEHAT di gateway terpisah. | tidak: integrasi SATUSEHAT di luar cakupan, hanya dicatat sebagai kemungkinan. |
| https://github.com/team-basis/simrs | NOASSERTION | `README.md` (tanpa kode sumber): akses data tercatat termasuk yang hanya membaca, izin per peran. | ide: pencatatan akses baca belum dibuat. |
| https://github.com/nurisakbar/SIMRS-Garuda | tidak ada | `Pendaftaran.php`: nomor registrasi diisi dari formulir dengan aturan `required` saja. | tidak: nomor ditetapkan server. |
| https://github.com/maful/Aplikasi-Sistem-Informasi-Rumah-Sakit | tidak ada | `README.md` dan `admin/user.php`: akun bawaan dan sandi MD5. | tidak: akun pertama dibuat lewat artisan, hash bawaan Laravel. |
| https://github.com/jaisyullah/simrskreatifmedia | tidak ada | `grid_antrian/index.php`: keluaran generator kode, lebih dari 5.000 baris dalam satu berkas. | tidak. |
| https://github.com/Nasuco/poli-gizi-sirs | MIT | `routes/api.php` menaruh rute pengguna di balik `auth:sanctum`. | ide: seluruh `/api/*` di balik Sanctum. |

## Laravel: manajemen pasien, peran, dan audit

| Repositori | Lisensi | Temuan (berkas yang dibaca) | Keputusan |
|---|---|---|---|
| https://github.com/spatie/laravel-permission | MIT | `RoleMiddleware.php` dan `config/permission.php`: pemeriksaan peran per pengguna; pendaftaran pemeriksaan izin otomatis bisa dimatikan. | dipakai: hanya peran; hak akses didefinisikan di satu peta `Gate`. |
| https://github.com/laravel/sanctum | MIT | `src/Guard.php` menolak token yang lewat `expires_at` dan mencatat `last_used_at`. | dipakai: token API selalu berkedaluwarsa. |
| https://github.com/laravel/laravel | tidak ada | `bootstrap/app.php` dan `config/session.php`: susunan middleware dan opsi cookie. | dipakai sebagai kerangka baru. |
| https://github.com/spatie/laravel-activitylog | MIT | `config/activitylog.php` dan `LogsActivity.php`: pengecualian atribut dan mode hanya-yang-berubah. | ide: log sendiri yang kecil, hanya nama kolom. |
| https://github.com/owen-it/laravel-auditing | MIT | `Auditable.php` menyimpan perubahan atribut dengan daftar pengecualian. | tidak: menyimpan nilai lama dan baru akan menyalin keluhan pasien ke log. |
| https://github.com/RomaLytar/yammi-audit-log | MIT | `config/audit-log.php`: daftar pengecualian dan penyamaran `[redacted]`. | ide: di sini nilai tidak disimpan sama sekali. |
| https://github.com/bezhanSalleh/filament-shield | MIT | `config/filament-shield.php` menyediakan peran `super_admin`. | tidak: butuh panel Filament; tidak ada peran yang melewati pemeriksaan. |
| https://github.com/adamxcrew/klinik_l8 | MIT | `routes/web.php`: hanya pemeriksaan sudah login. | tidak: tanpa peran. |
| https://github.com/wadecalvin9/Laravel-Hospital-management-system | Apache-2.0 | `routes/web.php`: rute dikelompokkan di bawah `auth`. | tidak. |
| https://github.com/ibrahim-elshorbagy/Laravel-Hospital-Management-System | tidak ada | `routes/web.php`: grup rute per peran (admin, dokter, resepsionis, pasien). | ide: di sini rute memeriksa hak (`can:`), bukan nama peran. |

## Antarmuka dan aksesibilitas

| Repositori | Lisensi | Temuan (berkas yang dibaca) | Keputusan |
|---|---|---|---|
| https://github.com/alphagov/govuk-frontend | MIT | `input/template.njk`: `aria-describedby` menyambungkan petunjuk dan pesan galat, `inputmode` per isian. | dipakai sebagai pola, ditulis sendiri. |
| https://github.com/uswds/uswds | NOASSERTION | `_usa-table.scss`: tabel bertumpuk di layar sempit. | dipakai sebagai pola: baris menjadi kartu berlabel. |
| https://github.com/googlefonts/atkinson-hyperlegible-next | OFL-1.1 | `OFL.txt` dan `README.md`: huruf yang dirancang agar mudah dibedakan. | dipakai: berkas font lokal beserta lisensinya. |
