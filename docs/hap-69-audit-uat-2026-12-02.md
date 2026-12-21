# Audit awal HAP-69 - Sprint 2

Audit 2 Desember 2026 menguji `main` pada commit `1879be11aeee6ae3cdf4acfa83d83cb1695f0619`. Pemeriksaan dimulai lebih awal agar temuan dapat diperbaiki sambil PR tim diselesaikan. [HAP-69](https://myogaadi1234567.atlassian.net/browse/HAP-69) berstatus **In Progress**. Hasil ini berlaku untuk snapshot tersebut dan menjadi dasar tes ulang setelah integrasi.

## Prioritas Yoga - M01 sampai M03

Jira mencatat HAP-7 sampai HAP-15 sebagai Done. Acceptance diperiksa terhadap kode dan bukti tes pada SHA audit.

| Story | Pemeriksaan | Hasil |
| --- | --- | --- |
| HAP-7, buat program | Nama, tujuan, tanggal, pembuat, status draf, dan akses pengelola | Tercakup di `ProgramCreationTest` Feature dan Dusk. |
| HAP-8, aktifkan program | Draf lengkap bisa aktif. Data yang tidak lengkap dan transisi yang tidak sah ditolak. Aktivasi tercatat | Tercakup di `ProgramStatusWorkflowTest` Feature dan Dusk. |
| HAP-9, arsip program | Program Selesai dapat diarsipkan dengan alasan. Relasi lokasi tetap ada dan hapus ditolak | Aksi arsip lulus pada fixture berstatus Selesai. Transisi Aktif ke Selesai belum tersedia di aplikasi. Tindak lanjut [HAP-74](https://myogaadi1234567.atlassian.net/browse/HAP-74). |
| HAP-10, buat lokasi | Induk program wajib, nama wajib, koordinat opsional dalam rentang, dan batas role | Tercakup di `SiteManagementTest` Feature dan `SiteCreationTest` Dusk. |
| HAP-11, daftar lokasi | Pencarian nama, filter program, dan 20 baris per halaman | Lulus di CI main dan pada pengulangan Feature lokal. |
| HAP-12, koreksi dan hapus lokasi | Alasan serta audit sebelum/sesudah, induk terkunci setelah dipakai petak, hapus ditolak bila direferensikan | Tercakup di `SiteManagementTest`. Dusk memeriksa modal di atas sidebar. |
| HAP-13, buat petak | Kode unik per lokasi, kapasitas positif, dan lokasi wajib | Tercakup di `PlotCreationTest` Feature dan Dusk. |
| HAP-14, kapasitas petak | Ambang 90%, slot terakhir, status penuh, dan penolakan pencatatan pohon setelah kapasitas habis | Tercakup di `PlotCapacityTest` Feature dan Dusk. |
| HAP-15, tutup petak | Alasan wajib, jejak audit, riwayat tetap tersedia, petak hilang dari form pohon dan kelompok baru | Tercakup di `PlotClosureTest` Feature dan Dusk pada main setelah [PR #37](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/37). |

Playwright membuka daftar program, lokasi, dan petak dengan akun pengelola pada 1440 dan 390 piksel. Ketiga halaman mengembalikan HTTP 200. Shell memakai sidebar, topbar, dan font Inter. Lebar dokumen tidak melewati viewport pada kedua ukuran setelah filter atau ringkasan siap. Bukti layar memakai data SQLite uji. Shell, judul, posisi aksi, filter, dan kolom dibandingkan dengan pola M01-M03 yang disimpan di repo. Form dan modal mengikuti komponen Filament bersama. Acuan visual dan batas scope ada di [panduan UI](ui-design.md).

Pada layar 390 piksel, akun petugas masuk ke `/petugas` dan akun warga masuk ke `/warga`. Akses petugas ke `/app/sites` dan akses warga ke `/app/plots` sama-sama ditolak dengan HTTP 403. Bukti ukur akses dan tampilan ada di `artifacts/hap-69-2026-12-02/playwright-baseline.json`.

## Bukti tes pada baseline

- [CI main, percobaan kedua](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/46899413960/attempts/2) lulus Composer, Vite, migrasi/seeder MySQL dan SQLite, rute panel, 11 Unit, 312 Feature, dan 19 Dusk. Dusk mencakup shell untuk pengelola, petugas, dan warga serta alur bisnis yang tercatat sebagai tes browser di repo.
- Percobaan CI pertama pada SHA yang sama kehilangan koneksi ke server selama Dusk. Ini terjadi juga pada run lama, sehingga dicatat di [HAP-75](https://myogaadi1234567.atlassian.net/browse/HAP-75).
- Pemeriksaan Feature M04, M05, M07 dan M08 pada SQLite terisolasi lulus 140 tes dan 599 assertion. Probe tambahan untuk kasus yang belum tercakup menemukan masalah kuota dan transisi status.
- Ulangan lokal awal mendapat 322 dari 323 Unit/Feature lulus. `SiteManagementTest` berhenti saat pemuatan kelas `Illuminate\View\ViewException` dari dependency lokal. Hasil ini dicatat terpisah dari CI yang lulus.
- Pengulangan terarah setelah memulihkan kelas Laravel dan template pagination Livewire dari instalasi bersih dengan lockfile yang sama lulus 44 tes Feature Yoga dengan 264 assertion. Bukti ada di `artifacts/hap-69-2026-12-02/yoga-feature-verified.txt`.
- Ulangan lokal awal Dusk mendapat 18 dari 19 lulus. Tes modal lokasi mencari tombol **Batal** saat server uji belum memasang `APP_LOCALE=id` seperti konfigurasi contoh proyek.
- Tes modal lokasi lulus pada pengulangan terarah setelah bahasa server uji disamakan dengan konfigurasi contoh.
- Ringkasan hasil dan tangkapan layar disimpan di `artifacts/hap-69-2026-12-02/`.

## Temuan dan pemilik

| Pemilik | Backlog | Temuan yang harus dibereskan |
| --- | --- | --- |
| Yoga | [HAP-74](https://myogaadi1234567.atlassian.net/browse/HAP-74), [HAP-75](https://myogaadi1234567.atlassian.net/browse/HAP-75), [HAP-76](https://myogaadi1234567.atlassian.net/browse/HAP-76) | Alur program sampai Selesai dan arsip, kestabilan server Dusk di CI, lingkungan staging untuk smoke test. |
| Arif | [HAP-77](https://myogaadi1234567.atlassian.net/browse/HAP-77) | Kesepakatan yang tanggal akhirnya lewat masih dapat diterima dan menjadi aktif. Uji dan atur pelepasan reservasi untuk kesepakatan menunggu yang kedaluwarsa. |
| Wira | [HAP-78](https://myogaadi1234567.atlassian.net/browse/HAP-78), [HAP-79](https://myogaadi1234567.atlassian.net/browse/HAP-79), [HAP-80](https://myogaadi1234567.atlassian.net/browse/HAP-80) | Koreksi rencana menerima penugasan pohon lain, form realisasi menolak foto PNG valid, dan indikator terlambat hilang saat realisasi dikembalikan. |
| Bitari | [HAP-81](https://myogaadi1234567.atlassian.net/browse/HAP-81), [HAP-82](https://myogaadi1234567.atlassian.net/browse/HAP-82) | Aksi dengan status lama menimpa kegiatan yang selesai atau mencatat hadir dua kali. Peserta yang ditandai hadir juga tidak lagi dihitung sebagai pemakai kuota. |
| Rofii | [HAP-22 sampai HAP-24](https://myogaadi1234567.atlassian.net/browse/HAP-22), [PR #35](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/35) | M04 dan M05 diperiksa dengan suite terarah. M06 masih menunggu integrasi dan perbaikan pada story/PR yang sudah tersedia. |

Sembilan tiket baru berada di backlog dengan label `uat-sprint-2` dan hubungan `relates to` ke HAP-69. Temuan baru dibuat berdasarkan probe dengan data sintetis dan database terisolasi. Penelusuran kasus status lama dilakukan secara deterministik dengan dua pembacaan record. Uji beban bersamaan belum dilakukan.

## UAT lanjutan setelah HAP-67 dan HAP-68

| Alur | Bukti yang masih dibutuhkan |
| --- | --- |
| M03 ke M06 | Tambah pohon lewat petugas, pastikan kuota petak, lalu periksa katalog dan permohonan warga dengan data pohon yang sama. Selesaikan HAP-22 sampai HAP-24 dan review PR #35. |
| M07/M08 ke M09 | Dari kegiatan dan peserta, buat penugasan untuk petugas yang benar. Uji konfirmasi, penolakan, pembatalan/penjadwalan ulang dan scope petugas. HAP-31 sampai HAP-33 masih perlu integrasi. |
| M10/M11 ke M12 | Ajukan dan terima adopsi, buat laporan dari warga dan petugas yang sesuai, lihat bukti privat, tindak lanjuti, dan cek status akhir. PR #32 belum merge. |
| M13/M14 ke M15 | Dari penugasan dan rencana, serahkan realisasi, verifikasi, catat pengamatan dan koreksi, lalu cek riwayat dan isolasi antarpetugas. PR #36 belum merge. |

Pada kandidat terintegrasi, ulangi login, akses panel yang sesuai, penolakan lintas role, logout, data kosong, validasi, pencarian, alur edit, dan tampilan ponsel pada ketiga panel. Lampirkan bukti hasil per role dan SHA. HAP-69 memblokir penutupan HAP-73 sampai hasil akhir tersedia.

Jira kini menunjukkan urutan HAP-72 → HAP-67 → HAP-68 → HAP-69 → HAP-73. Arah empat hubungan ini dibetulkan agar sesuai jadwal. Audit awal HAP-69 bisa berjalan sambil menunggu integrasi. HAP-67, HAP-68, dan HAP-73 tetap To Do.

## Catatan rilis dan deployment

GitHub belum mencatat environment atau deployment pada saat audit. CI adalah bukti build dan pengujian. Smoke test staging menunggu lingkungan yang disetujui dan kandidat hasil integrasi. [HAP-76](https://myogaadi1234567.atlassian.net/browse/HAP-76)

Smoke lokal memakai instalasi Composer tanpa dependency dev, SQLite terisolasi, `APP_ENV=production`, `APP_DEBUG=false`, session database, dan cache hasil `artisan optimize`. `/up`, `/login`, dan CSS hasil build masing-masing mengembalikan HTTP 200. Bukti ada di `artifacts/hap-69-2026-12-02/local-release-smoke.json`. Pengujian MySQL di baseline tercatat di CI. HTTPS, target staging, dan ketahanan simpan bukti setelah restart akan diuji di HAP-76.

1. Tentukan SHA dan URL staging. Gunakan PHP 8.3 atau lebih baru dengan `intl` dan `pdo_mysql`, MySQL khusus staging, serta runtime web dengan document root `public`. Gunakan HTTPS, `APP_DEBUG=false`, dan APP_KEY yang stabil melalui penyimpanan rahasia.
2. Jalankan Composer instalasi produksi sebelum build tema Vite. Pastikan `storage` dan `bootstrap/cache` dapat ditulis. Gunakan volume yang persisten untuk disk `private` karena bukti M14 berada pada disk bernama itu, lalu uji unduh setelah restart.
3. Pastikan target migrate dengan akun yang benar dan pastikan cadangan bisa dipulihkan. Jalankan `php artisan migrate --force` serta `php artisan optimize` pada target. Buat akun UAT khusus melalui jalur yang disetujui. Pasang Laravel Scheduler untuk pekerjaan kedaluwarsa adopsi yang sudah didefinisikan di `routes/console.php`.
4. Cek `/up`, `/login`, aset dan database/session. Login sebagai pengelola, petugas, dan warga, lalu cek satu alur utama serta satu pembatasan akses pada setiap role. Periksa bukti privat pada role yang berhak dan pastikan tetap tersedia setelah restart.
5. Catat SHA, waktu pemeriksaan dalam WIB, status, dan keputusan rilis. Jika smoke gagal, pulihkan rilis aplikasi terakhir yang sesuai dengan skema. Evaluasi perubahan migrasi dan cadangan sebelum pemulihan data. [Panduan deployment Laravel 13](https://laravel.com/php/docs/13.x/deployment)
