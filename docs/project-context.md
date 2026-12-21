# Konteks proyek Hijauku untuk AI agent

Pakai dokumen ini sebagai ringkasan kerja. Jira tetap sumber status dan tanggal, GitHub sumber kode/branch/PR/CI, sedangkan proposal dan Stitch menjadi sumber rancangan. Status proyek dan Sprint 1 diperiksa ulang pada 26 November 2026. Periksa lagi sumber live sebelum mengubah status, branch, atau jadwal.

## Identitas dan scope

- Produk: Hijauku - Adopsi Pohon.
- Repository: `PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon`.
- PM: Yoga (`@mygads`).
- Roster: Yoga, Bitari, Arif, Wira, dan Rofii. Dinda bukan anggota.
- Materi kuliah menyebut jumlah kelompok yang berbeda: PDF Ketentuan Proyek menyebut 6-7 orang, teks LMS Sprint 00 menyebut 5-6 orang. Konfirmasi dosen untuk tim lima orang masih terbuka.
- Scope aktif: 5 epic dan 45 story HJK-001 sampai HJK-045 untuk M01 sampai M15. Setiap anggota punya 3 modul × 3 story = 9 story. HAP-6 dan M16-M18 di luar scope; tabel/model terkait yang masih ada hanya scaffold.
- Stack: PHP 8.3+, Laravel 13, Filament 5, Blade, Vite, Eloquent, MySQL 8+. Panel: manager `/app`, field_staff `/petugas`, citizen `/warga`.

## Kondisi Jira terakhir

Pemeriksaan 16 Desember 2026. Seluruh 45 cerita pengguna dari lima epik sudah Done di Jira. Sprint 1 mencakup 30 cerita dan Sprint 2 mencakup 15 cerita. HAP-67 dan HAP-68 sudah diverifikasi setelah integrasi. Hasil rilis dan pemeriksaan akhir dicatat terpisah di [HAP-69](https://myogaadi1234567.atlassian.net/browse/HAP-69) dan [HAP-73](https://myogaadi1234567.atlassian.net/browse/HAP-73).

| Anggota | Modul | Jira | PR utama Sprint 2 |
| --- | --- | --- | --- |
| Yoga | M01-M03 • Program, lokasi dan petak | HAP-7 sampai HAP-15 | #33 dan #37 |
| Rofii | M04-M06 • Jenis, kelompok penanaman dan inventaris | HAP-16 sampai HAP-24 | #35 |
| Bitari | M07-M09 • Kegiatan, pendaftaran dan penugasan | HAP-25 sampai HAP-33 | #38 |
| Arif | M10-M12 • Permohonan, kesepakatan dan masalah pohon | HAP-34 sampai HAP-42 | #32 |
| Wira | M13-M15 • Rencana, perawatan dan pertumbuhan | HAP-43 sampai HAP-51 | #36 |

Sprint 1 sudah ditutup dengan 37 item Done. Untuk rincian tes, cakupan peran dan bahan review Sprint 2, buka [laporan](review-sprint-2.md).

## Sprint dan branch

- Sprint 0 adalah persiapan minggu 5, 12-18 Oktober, dan sudah ditutup.
- Sprint 1 mengikuti kalender kuliah minggu 6-10, 19 Oktober-22 November. Minggu 6 direncanakan untuk backlog/refinement tanpa coding. Story coding dijadwalkan mulai minggu 7.
- Sprint 1 tetap minggu 6-10, 19 Oktober-22 November 2026. Totalnya 30 story, enam per anggota dari dua modul utuh. Lima belas story dari satu modul per anggota dimajukan dari Sprint 2, dengan satu story tiap anggota due 15 November dan dua lainnya due 22 November.
- Sprint 2 tetap minggu 11-15, 23 November-27 Desember 2026. Lima belas story dijadwalkan selesai pada minggu 12: dua story per anggota di minggu 11 dan satu di minggu 12. Minggu 13 untuk integrasi PR; minggu 14 untuk UAT, pemeriksaan deploy, dan dokumentasi rilis; minggu 15 untuk temuan, laporan akhir, dan persiapan presentasi.
- Tiga story satu modul tetap berada dalam sprint yang sama. Pemindahan modul dilakukan utuh; beberapa alur lintas modul menunggu integrasi dependensinya di Sprint 2. Gunakan schema contract/fixture untuk tes story terisolasi dan lakukan UAT lintas modul setelah seluruh PR tergabung. Tiga PBI per modul bukan sembilan PBI per fitur; sembilan adalah total story per anggota.
- Satu branch personal per anggota. Nama yang diterima PM: Yoga `yoga`, Bitari `bitaridamar`, Arif `arif`, Wira `ayuwira`, Rofii `Rofii`. Jangan rename atau menghapus branch yang masih menyimpan commit unik.
- Setiap commit dan PR wajib mencantumkan key HAP huruf kapital. Acceptance, tes, CI, review, dan penerimaan PM harus lengkap sebelum story Done. Pada akhir sprint, setiap anggota menyiapkan satu PR berisi pekerjaan sprintnya. Pemilik menyinkronkan `main`, menyelesaikan konflik, menjalankan tes lagi, dan meminta Yoga review. Setelah approval PM dan semua syarat branch protection lulus, penulis PR menggabungkannya. Task integrasi ditutup setelah PR terkait merged dan CI lulus. Jika pemeriksaan integrasi menemukan acceptance gagal, buka kembali story.
- Sprint 1 memiliki satu task persiapan PR per anggota, HAP-62 sampai HAP-66, due 22 November, lalu HAP-71/HAP-72 untuk integrasi dan penutupan sprint oleh PM. HAP-70 dihapus karena menjadi duplikasi; pemeriksaan kesiapan, sinkronisasi `main`, konflik, schema, UI, test, dan CI sudah dimasukkan ke instruksi task integrasi.
- Sprint 2 memiliki HAP-67/HAP-68 untuk integrasi PR pada minggu 13, HAP-69 untuk UAT/deploy/dokumentasi rilis pada minggu 14, dan HAP-73 untuk temuan UAT, laporan akhir, serta persiapan presentasi pada minggu 15. Hubungan Jira **blocks**: HAP-62/63/64 sebelum HAP-71; HAP-65/66 dan HAP-71 sebelum HAP-72; HAP-72 sebelum HAP-67; lalu HAP-67 sebelum HAP-68, HAP-68 sebelum HAP-69, dan HAP-69 sebelum HAP-73.

## GitHub dan CI

CI main setelah PR #53 lulus pada 26bcf38. Ambil versi remote terbaru sebelum mulai bekerja.

Workflow CI memeriksa push ke `main` dan branch personal, PR yang menuju `main`, lalu hasil setelah merge ke `main`. Perubahan ini masuk lewat PR #25. Push branch memberi umpan balik lebih awal; pemeriksaan PR tetap menjadi gerbang merge. Branch protection `main` mewajibkan `install-and-build`, satu approval, penyelesaian percakapan, dan branch yang sudah mengikuti `main` terbaru. Setelah PR anggota lain digabung, pemilik PR berikutnya perlu menyinkronkan branch, menunggu CI baru, lalu meminta review lagi. Rincian konflik dan langkah perbaikan ada di [panduan CI](ci-workflow.md).

- PR #17 berisi HAP-8/HAP-9 dan merged. CI run `42774855543` lulus, termasuk Unit, Feature, build frontend, migration SQLite/MySQL, dan Dusk untuk alur M01.
- PR #16 berisi HAP-44/HAP-45 dan merged. CI run `42826130678` lulus.
- PR #18 memperbarui catatan HAP-8/HAP-9 dan merged.
- PR #19 menyelaraskan shell tiga panel Filament dengan tema Stitch dan sudah merged.
- Setelah tiap PR Sprint 1 merged, main CI terakhir lulus pada SHA `8bc3b1b`. PR #24, #28, #29, dan #30 lulus CI pada head PR masing-masing; PR #20 juga lulus CI sebelum merge. Detail PR dan statusnya dirangkum di [laporan audit](sprint-1-audit-uat-2026-11-26.md).
- Arif menggabungkan PR #32 setelah persetujuan Yoga.
- Pertahankan branch personal anggota. Branch `rofii` huruf kecil adalah branch terpisah yang masih memiliki commit unik; jangan hapus atau gabungkan sebelum pemilik memeriksa isinya.
- PR fitur yang sudah merged mencakup #2/#4/#17/#18 untuk M01, #20 untuk M02, #24 untuk M04-M05, #30 untuk M07-M08, #28 untuk M10-M11, dan #29 untuk M13-M14. PR #31 hanya memperbarui README. PR #12/#14/#15 ditutup tanpa merge; branch personal dan commit unik tetap dipertahankan.

## Implementasi aplikasi

- Fondasi Laravel/Filament, tiga panel, autentikasi, Policy dasar, migration awal, seeder demo, dan CI sudah tersedia.
- M01 HJK-001 sampai HJK-003 sudah di `main`: pengelola mencatat program sebagai draf, mengaktifkan program, dan mengarsipkan program selesai. Validasi, Policy, audit log, tes Feature, dan tes Dusk tersedia.
- M02 HJK-004 sampai HJK-006 sudah masuk `main` melalui PR #20. Resource lokasi memakai shell dan tema Filament bersama, `SitePolicy`, validasi koordinat, filter program, pencarian, pagination 20, pembatasan perubahan program bila lokasi memiliki petak, audit log alasan/nilai sebelum-sesudah, serta perlindungan hapus untuk lokasi yang masih dipakai. Schema `sites` sudah ada, jadi tidak ada migration baru. Jira menampilkan HAP-10/11/12 Done. UI mengikuti bagian yang tersedia di frame Stitch M02; form/detail tidak memiliki frame pembanding dan gap filter lanjutan dijelaskan di `docs/ui-design.md`.
- M03 masuk ke main lewat #33 dan #37. Cakupannya meliputi pembuatan petak, kapasitas dan penutupan.
- M04-M05 HJK-010 sampai HJK-015, M07-M08 HJK-019 sampai HJK-024, M10-M11 HJK-028 sampai HJK-033, dan M13-M14 HJK-037 sampai HJK-042 sudah masuk `main` lewat PR Sprint 1 #24, #30, #28, dan #29.
- M06, M09, M12 dan M15 sudah digabung. Periksa perubahan lanjutan di GitHub sebelum mengubah alur terkait.
- Implementasi di atas memakai panel Filament dan Livewire. Belum ada REST API terpisah untuk CRUD; jangan membuat API tanpa acceptance Jira.
- PR #19 menyatukan tema dan shell tiga panel dengan acuan Stitch. Untuk frame yang dipetakan, target visual 1:1 berlaku pada elemen yang ditunjukkan. Form/detail tanpa frame memakai pola Filament reusable dan gap dicatat. Isi M01 tetap mengikuti acceptance; lihat `docs/ui-design.md`.
- Gate panel tidak cukup untuk membatasi record. Resource baru tetap memerlukan Policy, query ownership, validasi, tes akses, dan transaksi untuk aturan kuota/kapasitas/alokasi.
- Simpan bukti foto secara privat. Pengirim laporan tidak boleh memverifikasi laporannya sendiri.

## Keamanan kerja lokal

- Jangan membaca, menimpa, atau membagikan `.env` milik pemilik. Jangan menjalankan migration, seeder, `migrate:fresh`, atau Dusk ke MySQL pribadi/bersama.
- Tes memakai SQLite in-memory dari phpunit atau file SQLite terisolasi. Development MySQL hanya pada database khusus proyek.
- Pertahankan `desain.md` dan `.playwright-mcp/`. Jangan commit credential, token, data pribadi, atau foto nyata.
- Untuk proposal, video, atau slide, perlakukan sebagai rancangan awal. Jangan memasukkan riwayat status issue, PR, atau implementasi internal sebagai isi proposal. Baca `docs/proposal-audit.md` hanya jika tugas memang terkait dokumen tersebut.

## Urutan baca agent

1. `AGENTS.md`.
2. `docs/project-context.md` dan `docs/source-audit.md`.
3. `docs/architecture.md`, `docs/database.md`, `docs/requirements.md`, serta acceptance Jira yang ditugaskan.
4. `docs/jira-workflow.md` dan `CONTRIBUTING.md` sebelum mengubah backlog atau Git.
5. `docs/ui-design.md` untuk layar yang terkait.

Kerjakan satu story yang diminta. Lapor file yang berubah, acceptance yang dipenuhi, tes yang benar-benar dijalankan, serta gap yang masih ada. Jangan merge tanpa arahan PM dan jangan mengarang jam aktual.
