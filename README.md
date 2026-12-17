# Hijauku - Adopsi Pohon

Hijauku dipakai untuk mencatat program penghijauan, kegiatan lapangan, adopsi pohon, serta perawatan dan pertumbuhan pohon. Aplikasi dibuat dengan Laravel 13 dan Filament 5 dalam satu aplikasi dengan panel untuk pengelola, petugas, dan warga.

## Kondisi proyek

Pemeriksaan 16 Desember 2026. Seluruh 45 cerita pengguna dari lima epik sudah Done di Jira. Sprint 1 mencakup 30 cerita dan Sprint 2 mencakup 15 cerita. HAP-67 dan HAP-68 sudah diverifikasi setelah integrasi. Hasil rilis dan pemeriksaan akhir dicatat terpisah di [HAP-69](https://myogaadi1234567.atlassian.net/browse/HAP-69) dan [HAP-73](https://myogaadi1234567.atlassian.net/browse/HAP-73).

| Anggota | Modul | Jira | PR utama Sprint 2 |
| --- | --- | --- | --- |
| Yoga | M01-M03 • Program, lokasi dan petak | HAP-7 sampai HAP-15 | #33 dan #37 |
| Rofii | M04-M06 • Jenis, kelompok penanaman dan inventaris | HAP-16 sampai HAP-24 | #35 |
| Bitari | M07-M09 • Kegiatan, pendaftaran dan penugasan | HAP-25 sampai HAP-33 | #38 |
| Arif | M10-M12 • Permohonan, kesepakatan dan masalah pohon | HAP-34 sampai HAP-42 | #32 |
| Wira | M13-M15 • Rencana, perawatan dan pertumbuhan | HAP-43 sampai HAP-51 | #36 |

Lihat [laporan dan panduan demo](docs/review-sprint-2.md) serta [presentasi lima menit](docs/presentasi-sprint-2.pdf). Jadwal Sprint 2 mengikuti kalender 23 November sampai 27 Desember 2026. HAP-6 dan M16-M18 berada di luar lingkup.

## Tampilan dan API

M01 dan M02 memakai Resource Filament/Livewire, Policy, validasi server, pencatatan audit, serta tes Feature dan Dusk sesuai acceptance story. Shell tiga panel memakai tema bersama. Daftar M02 mengikuti frame Stitch yang tersedia; form dan detail belum punya frame pembanding, dan kontrol filter lanjutan belum punya acceptance. Karena itu, kesesuaian 1:1 hanya diklaim untuk elemen yang benar-benar ditunjukkan frame, bukan seluruh layar.

Story yang sudah diterapkan memakai request Livewire dari Filament. Saat ini tidak ada REST API terpisah untuk CRUD. API baru dibuat jika ada requirement dan acceptance criteria Jira yang memang membutuhkannya. Detail dan gap visual ada di [panduan UI](docs/ui-design.md).

## Teknologi

- PHP 8.3 atau lebih baru, Laravel 13, Filament 5, Blade, Vite, dan Eloquent.
- MySQL 8+ untuk database development.
- SQLite terisolasi untuk tes cepat dan browser test.
- Laravel Dusk untuk alur browser; GitHub Actions menjalankan Unit, Feature, build aset, pemeriksaan migrasi, dan Dusk.

## Persiapan lokal

1. Pasang PHP dengan ekstensi PDO MySQL, SQLite, mbstring, OpenSSL, fileinfo, zip, XML, ctype, curl, dan tokenizer; Composer 2; Node.js 22; MySQL 8+; serta Git.
2. Clone repository:

       git clone https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon.git
       cd Hijauku-Adopsi-Pohon

3. Buat database khusus proyek di MySQL, lalu ikuti [panduan setup lokal](docs/local-setup.md). Di Windows, script `.\scripts\setup.ps1` membantu menyiapkan aplikasi. Script tidak mengganti `.env` yang sudah ada dan meminta konfirmasi sebelum migrasi.
4. Jalankan aplikasi:

       php artisan serve
       npm run dev

Jangan arahkan migration, seeder, atau browser test ke database pribadi atau database bersama. Jangan jalankan `migrate:fresh` pada database yang menyimpan data.

## Akun demo lokal

Seeder menyediakan tiga akun. Pada setup lokal standar, password ketiganya `demo-hijauku`.

| Role | Email | Panel |
| --- | --- | --- |
| Pengelola | `pengelola@hijauku.test` | `/app` |
| Petugas lapangan | `petugas@hijauku.test` | `/petugas` |
| Warga | `warga@hijauku.test` | `/warga` |

Semua akun masuk dari <http://127.0.0.1:8000/login>. Password dapat diganti lewat `DEMO_PASSWORD` pada `.env`. Untuk database demo terpisah dan panduan presentasi, ikuti [Demo Hijauku untuk dosen](docs/demo-presentasi.md). Jangan memakai akun demo di deployment.

## Pemeriksaan

Jalankan dari root repository:

    php artisan test --testsuite=Unit
    php artisan test --testsuite=Feature
    php artisan dusk
    npm run build

Sebelum menjalankan Dusk secara lokal, siapkan database SQLite khusus Dusk sesuai [panduan setup lokal](docs/local-setup.md#menjalankan-laravel-dusk). CI menggunakan database sementara dan tidak memakai database development tim.

## Kerja tim

Setiap anggota memakai satu branch personal untuk seluruh story miliknya. Nama branch yang saat ini terlihat di GitHub adalah Yoga `yoga`, Bitari `bitaridamar`, Arif `arif`, Wira `ayuwira`, dan Rofii `Rofii`. Perbedaan huruf besar atau nama branch sedikit berbeda sudah diterima PM; jangan mengganti nama branch aktif. Sertakan key HAP kapital di setiap commit dan PR.

Story baru boleh ditandai Done setelah acceptance dan tes terpenuhi pada branch personal yang sudah di-push, CI terbaru lulus, serta review dan penerimaan PM selesai. Pada akhir sprint, setiap anggota membuka satu PR yang berisi story sprintnya. Penulis menyinkronkan `main` dan menyelesaikan konflik. PM mengatur urutan review dan memberi approval untuk PR anggota; setelah semua syarat branch protection lulus, penulis PR menggabungkan PR-nya sendiri. CI harus hijau dan percakapan review selesai. PR PM tetap harus memenuhi pemeriksaan yang diwajibkan GitHub; jangan menganggap pengecualian self-review aktif sebelum status PR mengonfirmasinya. Task integrasi sprint ditutup setelah PR terkait merged dan CI akhir lulus. Jika integrasi menemukan acceptance yang gagal, story terkait dibuka kembali.

Rencana terbaru memuat 30 story Sprint 1, enam per anggota dari dua modul utuh, dan 15 story Sprint 2, tiga per anggota dari satu modul. Tiga story Sprint 2 per anggota dijadwalkan dua di minggu 11 dan satu di minggu 12. Minggu 13 dipakai untuk integrasi PR, minggu 14 untuk UAT, pemeriksaan deploy, dan dokumentasi rilis, lalu minggu 15 untuk perbaikan temuan, laporan akhir, dan persiapan presentasi. Rincian issue dan tanggal ada di [jadwal story](docs/task-schedule.md).

Panduan lengkap ada di [CONTRIBUTING.md](CONTRIBUTING.md), termasuk cara memperbarui `main`, commit, menghubungkan pekerjaan ke Jira, dan membuat PR.

## Peta dokumentasi

| Dokumen | Isi |
| --- | --- |
| [Arsitektur](docs/architecture.md) | Batas sistem, panel role, modul, dan keputusan teknis |
| [Kebutuhan](docs/requirements.md) | Roster, pembagian 45 story, aturan kompleksitas, dan scope |
| [Jadwal story](docs/task-schedule.md) | Rencana minggu, tanggal Jira, serta status terakhir yang diperiksa |
| [Database](docs/database.md) | Tabel, relasi, constraint, dan transaksi |
| [Panduan UI](docs/ui-design.md) | Pemetaan Stitch, implementasi saat ini, dan gap visual |
| [Audit sumber](docs/source-audit.md) | Pemeriksaan Jira, GitHub, CI, roster, dan bahan kuliah |
| [Alur Jira](docs/jira-workflow.md) | Acceptance criteria, estimasi, work log, branch, commit, dan PR |
| [CI dan sinkronisasi branch](docs/ci-workflow.md) | Pemicu CI, sinkronisasi `main`, konflik, dan checklist sebelum merge |
| [Setup lokal](docs/local-setup.md) | Clone, `.env`, database, seed, login, Dusk, dan perintah harian |
| [Demo presentasi](docs/demo-presentasi.md) | Database demo terpisah, akun, data contoh, dan batas fitur yang bisa ditunjukkan |
| [Onboarding agent](docs/agent-onboarding.md) | Urutan baca dan instruksi AI agent |

## Catatan keamanan

Jangan commit `.env`, token, password, data pribadi, atau foto asli. Foto bukti disimpan di disk privat dan hanya bisa dibuka setelah otorisasi. Baca aturan Policy dan ownership sebelum menambah Resource, Page, atau endpoint.
