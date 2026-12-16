# Audit sumber dan status proyek

## Integrasi Sprint 2, 16 Desember 2026

Pemeriksaan 16 Desember 2026. Seluruh 45 cerita pengguna dari lima epik sudah Done di Jira. Sprint 1 mencakup 30 cerita dan Sprint 2 mencakup 15 cerita. HAP-67 dan HAP-68 sudah diverifikasi setelah integrasi. Hasil rilis dan pemeriksaan akhir dicatat terpisah di [HAP-69](https://myogaadi1234567.atlassian.net/browse/HAP-69) dan [HAP-73](https://myogaadi1234567.atlassian.net/browse/HAP-73).

Lihat [bukti tiap modul dan demonstrasi](review-sprint-2.md). CI [26bcf38](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/49840851846) dan [rilis](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/49841902018) lulus. Catatan di bawah mengikuti tanggal pemeriksaannya masing-masing.

## Riwayat Sprint 2, 26 November 2026

Jira: HAP-13/HJK-007 dan HAP-14/HJK-008 sudah Done setelah acceptance, tes, CI pada commit terbaru, dan pemeriksaan PM. HAP-15/HJK-009 tetap To Do. HAP-14 memiliki original estimate 6 jam, remaining estimate 0, dan tidak memiliki work log; jam aktual tidak dicatat.

GitHub: `origin/main` berada pada `8bc3b1b925d7af87a922f9ada8a1fd9b5bb7c160`. Kode HAP-14 yang diperiksa ada pada commit branch Yoga `13ad2a885f454067cc6108da63ceae526d4bb24e`, yang saat pemeriksaan sudah mencakup `origin/main` dan belum memiliki PR Sprint 2. Commit HAP-13 `78d08d6`, stabilisasi tes `54215e9`, implementasi HAP-14 `966a66d`, dan pembaruan audit sebelumnya `6dce507` ada pada branch itu. CI lulus pada commit kode tersebut di [run 45808233081](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/45808233081), termasuk migrasi/seeder SQLite dan MySQL, route panel, build aset, 11 tes Unit, 308 tes Feature, serta 17 tes Dusk. Jira Development panel menautkan HAP-14 ke commit dan build CI yang lulus. HAP-14 tetap menunggu PR integrasi Sprint 2 sesuai jadwal tim.

Pemeriksaan HAP-14 di branch `yoga`: Pint, 10 tes Feature terkait (49 assertion), 2 tes Dusk (6 assertion), dan `npm run build` lulus. Dusk lokal dijalankan terhadap SQLite khusus di worktree sementara dengan PHP `intl` aktif lewat konfigurasi sementara; `.env` dan MySQL pemilik tidak disentuh. Playwright memeriksa daftar kapasitas, batas 90%, pencatatan pohon terakhir, status penuh, pilihan petak penuh, dan lebar layar 390 px tanpa overflow. Layar daftar M03 dibandingkan dengan frame Stitch. Frame hanya mencakup daftar; form pencatatan pohon mengikuti pola Filament bersama dan tidak diklaim 1:1 terhadap frame yang tidak tersedia.

Sprint 1 sudah ditutup. Jira berisi 37/37 item berstatus Done: 30 story, 5 task persiapan PR anggota, serta HAP-71/HAP-72 untuk integrasi dan penutupan. PR integrasi Sprint 1 #20 (Yoga), #24 (Rofii), #30 (Bitari), #28 (Arif), dan #29 (Wira) sudah merged. CI pada head PR dan CI `main` terkini lulus. Uraian per orang, bukti, cakupan UAT, dan sisa pemeriksaan ada di [laporan audit Sprint 1 dan HAP-14](sprint-1-audit-uat-2026-11-26.md).

`origin/main` diuji pada worktree terpisah dengan SQLite khusus: 11 tes Unit/11 assertion dan 295 tes Feature/1.269 assertion lulus setelah PHP `intl` diaktifkan untuk proses tes. Dusk lengkap pada main lulus di CI run [45127557638](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/45127557638). Pengulangan Dusk lokal main lulus 12 dari 14 tes; halaman kesepakatan warga terkena batas eksekusi PHP 30 detik, sementara tes tanggal kesepakatan mengasumsikan kalender masih di bulan yang sama. Tes Dusk terarah HAP-14 lulus 2/2 dengan PHP intl aktif. Detail dan usulan perbaikan ada di [laporan audit Sprint 1 dan HAP-14](sprint-1-audit-uat-2026-11-26.md). Jangan menyamakan hasil lokal yang sebagian gagal dengan hasil CI yang hijau.

Bagian setelah ini adalah snapshot historis sesuai tanggal judulnya. Jika ada perbedaan, gunakan pemeriksaan 26 November di atas dan periksa Jira/GitHub live sebelum melakukan perubahan.

## Riwayat akses merge GitHub, diperiksa 19 November 2026

Penyebab anggota tidak bisa merge adalah aturan proteksi `main` membatasi siapa yang boleh memperbarui branch dan hanya mencantumkan akun Yoga. Akun GitHub untuk Yoga, Bitari, Arif, Wira, dan Rofii sekarang semuanya tercantum di daftar tersebut, dan kelimanya memiliki akses Write. Pengaturan ini tidak menonaktifkan kewajiban PR: satu approval dari reviewer yang memiliki akses Write, status `install-and-build` yang lulus, percakapan review yang selesai, dan branch yang mengikuti `main` tetap diwajibkan. PM mengatur urutan dan memberi approval; penulis PR boleh merge setelah semua syarat terpenuhi. Push langsung tidak boleh dipakai untuk melewati pemeriksaan PR.

PR #24 milik Rofii sudah merged pada 19 November 2026. `main` sekarang berada di `4362eb8`; CI setelah merge lulus pada [run 44490955465](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/44490955465).

PR #30 Bitari masih terbuka pada head `4844b91`, sudah mengikuti `main` `4362eb8`, dan CI terbaru pada head tersebut lulus di [run 44531481441](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/44531481441). Dua temuan review tentang pendaftaran ulang peserta hadir dan pembatalan kegiatan sudah diperbaiki, dengan tes regresi. PM sudah memberi approval; penulis PR dapat merge setelah memastikan gate GitHub masih lulus. Judul PR masih menggandakan ringkasan dan deskripsinya masih menyebut baseline PR #19, jadi rapikan teks itu agar tidak membingungkan.

PR #28 milik Arif belum siap merge. Head tetap `843106c`, satu commit di depan tetapi 37 commit di belakang `main`, dan review masih berstatus meminta perubahan. CI run `44436425639` lulus pada head itu sebelum `main` maju, jadi belum menjadi bukti CI untuk branch yang sudah tersinkron. Temuan yang belum diselesaikan: reservasi alokasi pohon saat kesepakatan menunggu penerimaan, kesesuaian tampilan M11 dengan frame Stitch 24 atau persetujuan perubahan acceptance, serta pencantuman HAP-34/35/36 di deskripsi PR. Arif perlu mengambil `main` terbaru, menyelesaikan konflik bila ada, memperbaiki temuan, push, menunggu CI terbaru, lalu meminta review ulang.

Ada undangan Write terpisah yang masih menunggu untuk akun `kyeiki`. Akun itu bukan bagian dari roster lima anggota yang tercatat. Undangan tersebut tidak ditambahkan ke daftar pengguna yang diizinkan mengubah `main`; pastikan pemilik repo mengenali undangan itu sebelum menerimanya.

Panduan lain yang lebih lama di bawah mencatat keadaan saat audit sebelumnya. Jika berbeda, bagian akses GitHub 19 November ini dan status live GitHub menjadi acuan terbaru.

Catatan setelah pembaruan akses 19 November di atas merangkum kondisi Jira/GitHub pada 11-12 November 2026. Jira menjadi sumber status dan jadwal, GitHub sumber branch/commit/PR/CI, sedangkan proposal dan bahan kuliah sumber rancangan. Catatan tersebut adalah snapshot historis, bukan status live. Jika berbeda, gunakan bagian akses 19 November ini untuk aturan merge dan periksa Jira/GitHub langsung untuk status terbaru.

## Pembaruan CI dan GitHub, diperiksa 12 November 2026

PR #25 menambahkan CI pada push branch personal, memperbarui panduan tim, dan sudah merged pada 11 November. Main sekarang berada di `6a90faee2714972ef00eb0720406085f971c979e`. Pemeriksaan lulus untuk push branch Yoga [run 43039203744](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/43039203744), PR #25 [run 43039217557](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/43039217557), dan push setelah merge ke main [run 43039547106](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/43039547106). Push pada branch Wira juga terverifikasi lulus di [run 43179227109](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/43179227109). Alur dan checklist ada di [panduan CI](ci-workflow.md).

Setelah branch `yoga` disinkronkan ke `main`, CI push pada head `6a90fae` juga lulus di [run 43218046471](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/43218046471). Ini memastikan pemicu push personal tetap berjalan setelah konfigurasi masuk ke `main`.

Branch protection `main` sekarang mewajibkan status `install-and-build`, satu approval, percakapan review selesai, dan branch PR mengikuti `main` terbaru (`strict: true`). Push branch memberi umpan balik awal; CI PR dan push `main` tetap menjadi gerbang pemeriksaan sebelum dan sesudah merge. Jika PR lain lebih dulu masuk, pemilik PR berikutnya menyinkronkan `main`, menyelesaikan konflik sendiri, menunggu CI baru, lalu meminta PM review lagi.

PR #24 Rofii masih terbuka dan sekarang 11 commit di depan serta 2 commit di belakang `main`. GitHub menandainya `BEHIND`; CI run lama [42960780438](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/42960780438) lulus pada head sebelumnya, tetapi tidak cukup untuk merge setelah `main` berubah. Pemilik perlu menyinkronkan branch, memeriksa ulang review lama, lalu menunggu CI terbaru dan approval PM. Branch `rofii` huruf kecil terpisah, dengan 2 commit unik dan 35 commit di belakang `main`; jangan menghapus atau mengganti namanya sebelum pemilik memastikan commit tersebut sudah dipindahkan.

## Riwayat status pada 11 November 2026 setelah PR #20 dan PR #21

PR #20 Yoga sudah digabung ke `main` pada 11 November 2026. Merge commit fitur adalah `232e6a213897f87d1e081274767efa61dff6c63c`; CI run [42930124355](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/42930124355) lulus pada head `99176cd`. PR #21 lalu menggabungkan pembaruan dokumentasi setelah CI run [42932759405](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/42932759405) lulus. Branch `yoga` di-fast-forward ke `main` setelah PR #21. Jira menampilkan HAP-10/11/12 dan HAP-62 sebagai Done. Dari 45 story aktif, 10 Done, 7 In Progress, dan 28 To Do; HAP-1 Done, HAP-2 sampai HAP-5 In Progress. Total 45 story dan pembagian sembilan story per anggota tidak berubah. PR #12, #14, dan #15 tetap ditutup tanpa merge.

| Pemilik / modul | Status Jira | GitHub saat audit |
| --- | --- | --- |
| Yoga / M01-M02 | HAP-7/8/9/10/11/12 Done; M03 HAP-13/14/15 tetap Sprint 2. | HJK-001 sampai HJK-006 ada di `main`. PR #20 menggabungkan HJK-004/005/006; CI lulus. UAT browser dan tes lokal lulus sesuai catatan di bawah. HAP-13/14/15 belum dikerjakan. |
| Rofii / M04-M05 | HAP-16/17/18 In Progress; HAP-19/20/21 To Do, dimajukan ke Sprint 1. M06 HAP-22/23/24 tetap Sprint 2. | PR #12 ditutup tanpa merge. Branch `Rofii` 5 commit di depan dan 16 di belakang `main`. Review terakhir meminta perbaikan policy dan tes yang gagal; pemilik perlu memeriksa ulang pada branch terbaru sebelum membuka PR pengganti. |
| Bitari / M07-M08 | HAP-25 Done; HAP-26/27 In Progress; HAP-28/29/30 To Do, dimajukan ke Sprint 1. M09 HAP-31/32/33 tetap Sprint 2. | PR #15 ditutup tanpa merge. Branch `bitaridamar` 2 commit di depan dan 22 di belakang `main`. PR belum memiliki review; checklist acceptance pada PR lama belum menjadi bukti selesai. |
| Arif / M10-M11 | HAP-34/35 In Progress; HAP-36 To Do; HAP-37/38/39 To Do, dimajukan ke Sprint 1. M12 HAP-40/41/42 tetap Sprint 2. | PR #14 ditutup tanpa merge. Branch `arif` 6 commit di depan dan 16 di belakang `main`. Review terakhir meminta tes, batas query milik warga, dan pilihan pohon tersedia; pemilik perlu memeriksa ulang pada branch terbaru. |
| Wira / M13-M14 | HAP-43/44/45 Done; HAP-46/47/48 To Do, dimajukan ke Sprint 1. M15 HAP-49/50/51 tetap Sprint 2. | PR #13 dan #16 sudah merged. Pertahankan branch personal `ayuwira`; periksa apakah ada commit Sprint 1 yang belum masuk `main` sebelum penutupan. |

PR #20 sudah merged. PR #12, #14, dan #15 tetap ditutup tanpa merge; kondisi branch teman pada tabel mengikuti audit sebelumnya dan perlu diperiksa ulang sebelum integrasi. Pemiliknya mempertahankan commit unik, menyinkronkan `origin/main`, menyelesaikan konflik, meninjau temuan PR lama yang masih relevan, lalu membuka PR pengganti. Jangan hapus branch atau menganggap hasil CI lama masih berlaku.

Task HAP-62 berstatus Done setelah PR personal Yoga disiapkan. PR #20 sudah merged; HAP-71/HAP-72 tetap menangani integrasi branch anggota lain dan penutupan Sprint 1. Story HAP-10/11/12 berstatus Done setelah acceptance, tes, CI, dan penerimaan PM diperiksa. HAP-62 tidak menggantikan task integrasi.

Status HAP-16/17, HAP-26/27, dan HAP-34/35 tetap In Progress sampai acceptance, tes, CI, review, dan penerimaan PM dapat dibuktikan sesuai aturan issue. Due date HAP-16/HAP-34 (1 November) serta HAP-17/HAP-26/HAP-35 (8 November) sudah lewat. Tanggal lama dipertahankan sebagai riwayat; pemilik dan PM perlu menetapkan replan. Jangan membuat actual time atau work log dari tanggal target.

HAP-25 dan HAP-43 sudah Done tetapi masih menyimpan remaining estimate 4 jam dan 5 jam tanpa work log. Pemilik perlu meninjau sisa estimasi. Work log hanya dibuat oleh pelaksana untuk waktu nyata.

Deskripsi semua 45 story Sprint 1 dan Sprint 2 memuat pedoman bersama untuk frame Stitch, tema dan komponen Filament reusable, database, batas API, tes, branch personal, review, CI, dan status Done. HAP-10/11/12 kini Done. Deskripsi Jira HAP-10/11/12 masih memiliki kalimat lama yang menyebut implementasi belum masuk `main`; status/merge terlihat di Development panel, sedangkan komentar yang ada masih memuat status sebelum merge. HAP-11 menampilkan perubahan deskripsi yang belum disimpan di browser, jadi jangan menimpa draft itu tanpa diperiksa Yoga. Pemetaan branch: Yoga `yoga`, Bitari `bitaridamar`, Arif `arif`, Wira `ayuwira`, Rofii `Rofii`.

Deskripsi HAP-10/11/12 sudah memuat instruksi untuk melanjutkan dari `SiteResource`, pola form/tabel, Policy, Actions, dan tes M02. Setelah PR #20 merged, kalimat yang menyebut implementasi belum masuk `main` menjadi usang dan perlu dibereskan di Jira setelah draft HAP-11 diperiksa pemilik. Jangan menghapus atau menimpa draft deskripsi yang belum disimpan. Status ketiga story saat ini Done.

Pemeriksaan lokal untuk perubahan PR #20 lulus: 87 tes Feature (468 assertion), 11 tes Unit (11 assertion), 7 tes Laravel Dusk (46 assertion), Pint untuk file terkait, dan `npm run build`. UAT browser mencakup tambah, ubah, cari, filter, hapus lokasi, filter status program, dan tampilan ponsel tanpa overflow halaman. CI GitHub run `42930124355` juga lulus pada head `99176cd`. Frame Stitch M02 hanya menyediakan daftar; form/detail tidak punya frame pembanding dan kontrol filter lanjutan belum memiliki acceptance. Jadi kesesuaian UI yang diverifikasi dibatasi pada bagian yang ada di frame, bukan klaim 1:1 untuk seluruh layar.\n\nHAP-10/11/12 tidak memiliki work log Jira. Remaining estimate masih 4 jam, 3 jam, dan 5 jam. Jangan membuat work log retrospektif; PM dapat memperbarui sisa estimasi terpisah tanpa mencatat waktu aktual.

Jadwal Sprint 2 tetap mengikuti kalender kuliah, 23 November-27 Desember. Setelah 15 story dipindahkan ke Sprint 1, Sprint 2 berisi 15 story. Targetnya dua story per orang pada minggu 11 dan satu story per orang pada minggu 12. Minggu 13 untuk integrasi PR melalui HAP-67/HAP-68; minggu 14 untuk UAT, pemeriksaan deploy, dan dokumentasi rilis melalui HAP-69; minggu 15 untuk temuan, laporan akhir, dan presentasi melalui HAP-73.

Sprint 1 memuat 30 story dan enam story per anggota dari dua modul utuh. HAP-62 sampai HAP-66 mencatat PR personal tiap anggota siap ditinjau; HAP-71/HAP-72 menangani integrasi dan penutupan sprint dalam dua batch pada minggu 10. HAP-70 dihapus karena langkah kesiapan sudah disatukan ke instruksi HAP-71/HAP-72. Sprint 2 memuat 15 story dan tiga story per anggota; dua story dijadwalkan minggu 11 dan satu minggu 12. HAP-67/HAP-68 untuk integrasi minggu 13, HAP-69 untuk UAT/deploy minggu 14, dan HAP-73 untuk temuan/laporan/presentasi minggu 15. Issue link Jira **blocks**: HAP-62/63/64 sebelum HAP-71; HAP-65/66 dan HAP-71 sebelum HAP-72; HAP-72 sebelum HAP-67; HAP-67 sebelum HAP-68, HAP-68 sebelum HAP-69, dan HAP-69 sebelum HAP-73. Story count tetap 45; task koordinasi ini bukan PBI tambahan.

Sprint 0 yang benar adalah Sprint 0 - Persiapan, id 6, dan tetap Closed dengan HAP-61 di dalamnya. Sprint 0 duplikat id 9 yang berstatus Future dan hanya berisi HAP-61 telah dihapus.

Shell tiga panel Filament menggunakan tema bersama yang mengikuti font, palet, sidebar, topbar, dan area konten Stitch. Ini belum berarti semua halaman bisnis sudah 1:1. Untuk frame yang dipetakan, target visual 1:1 dinilai pada layar yang memang ada di frame; form/detail tanpa frame memakai pola Filament yang sama dan gap dicatat. Aksi atau data baru tetap memerlukan acceptance Jira.

## Sumber yang diperiksa

| Sumber | Hasil pemeriksaan |
| --- | --- |
| Ketentuan Proyek PPL dan Modul 1 | PDF menyebut kelompok 6-7 orang, sedangkan teks LMS menyebut 5-6 orang. Tim berisi lima orang; konfirmasi dosen masih diperlukan. |
| Rancangan arsitektur, proposal, dan bahan requirement/Scrum | Cocokkan kebutuhan, arsitektur, modul, jadwal, pengujian, dan batas fitur. Koreksi proposal dicatat pada [audit proposal](proposal-audit.md). |
| Jira | Ada 5 epic dan 45 story aktif HJK-001-HJK-045 untuk M01-M15. Pada pemeriksaan 26 November, Sprint 0 dan Sprint 1 sudah ditutup, Sprint 2 aktif. |
| GitHub | Repo `PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon`, branch personal, pull request, protection, dan CI diperiksa. |
| Stitch | Ada 25 frame. Pemetaan mockup ke 15 modul aktif ada di [panduan UI](ui-design.md). Mockup bukan bukti implementasi. |
| Canva dan proposal | Proposal Google Docs diperbarui dengan kalimat yang lebih mudah dibaca. Presentasi 27 slide sudah disimpan setelah persetujuan PM. |

## Roster dan rencana kerja

Anggota aktif adalah Yoga, Bitari, Arif, Wira, dan Rofii. Dinda tidak termasuk. Backlog Jira memiliki lima epic aktif, 45 story, dan kode HJK-001 sampai HJK-045. HAP-6 sudah dihapus permanen; M16-M18 berada di luar scope aktif. Jangan menomori ulang issue yang sudah dibuat.

Setiap orang memiliki tiga modul dengan tiga story per modul. Rencana Sprint 1 menempatkan satu modul utuh atau tiga story per anggota. Sprint 2 menempatkan dua modul utuh atau enam story per anggota. Pembagian ini menjaga PBI satu modul tetap dalam sprint yang sama, tetapi belum membuktikan tingkat kompleksitas yang diminta rubrik. Pemilik modul perlu memeriksa kompleksitas dan dependensi saat refinement.

Sprint 1 tetap berjalan pada minggu 6-10, 19 Oktober-22 November 2026. Sprint 2 berjalan pada minggu 11-15, 23 November-27 Desember 2026. Rencana awal memakai minggu 6 untuk backlog dan memulai coding pada minggu 7. Riwayat GitHub menunjukkan alur HJK-001 masuk ke `main` lewat PR #2 pada 22 Oktober. Tes Dusk dan penerimaan PM menyusul melalui PR #4 pada 25 Oktober. HAP-16 dan HAP-25 juga In Progress pada akhir minggu 6, sebelum tanggal mulai rencana minggu 7. Kalender sprint tidak berubah; tanggal target bukan work log. Lihat [jadwal mingguan](task-schedule.md).

## Status Jira pada 25 Oktober 2026

- HAP-1 dan HAP-61 berstatus Done setelah PM menerima fondasi Sprint 0.
- HAP-7 / HJK-001 berstatus Done setelah acceptance, tes browser, CI, dan merge PR #4.
- HAP-2 dan HAP-3 berstatus In Progress karena HAP-16 dan HAP-25 sedang dikerjakan. HAP-16 dan HAP-25 berstatus In Progress; HAP-8 sampai HAP-15, HAP-17 sampai HAP-24, dan HAP-26 sampai HAP-51 masih To Do.
- HAP-61 mempertahankan Original estimate 18 jam dan memiliki remaining estimate 0 jam. HAP-7 mempertahankan Original estimate 4 jam dan memiliki remaining estimate 0 jam.
- Tidak ada work log aktual yang dibuat atau diubah untuk HAP-61 maupun HAP-7. Pelaksana mengisi work log sendiri hanya untuk waktu yang benar-benar dipakai.
- Due date HAP-7 tetap 1 November 2026 sesuai rencana. Selesai lebih awal tidak mengubah tanggal target story lain.

## Snapshot historis 10 November sebelum PR #16 merged

Jira diperiksa ulang setelah pekerjaan M01 Yoga selesai. HAP-1, HAP-61, HAP-7, HAP-8, dan HAP-9 berstatus Done. HAP-8/HJK-002 dan HAP-9/HJK-003 selesai pada 10 November setelah target keduanya direvisi ke 9-15 November. Tanggal awal yang terlewati tetap tercatat sebagai riwayat; perubahan jadwal bukan catatan waktu kerja. Kedua issue tidak memiliki work log dan remaining estimate menjadi 0 jam.

PR #17 menggabungkan HAP-8/HAP-9 ke `main` pada 10 November dengan merge commit `a41c38a`. CI run `42774855543` lulus, termasuk tes Unit, Feature, Laravel Dusk, build frontend, serta pemeriksaan migrasi SQLite dan MySQL. Pada audit awal 11 November HAP-10 sampai HAP-15 berstatus To Do; rencana sprint kemudian diperbarui pada 11 November. Kini HAP-10 jatuh tempo 15 November; HAP-11/12 jatuh tempo 22 November; HAP-13/14 jatuh tempo 29 November; dan HAP-15 jatuh tempo 6 Desember 2026. Sprint 1 tetap berjalan sampai 22 November; Sprint 2 dimulai 23 November.

## Riwayat GitHub dan branch sampai 25 Oktober 2026

Rincian di bawah adalah riwayat pada 25 Oktober, bukan status PR terbaru. Untuk kondisi terbaru, gunakan pemeriksaan 26 November di awal dokumen.

PR #7 digabung pada 25 Oktober 2026 dengan merge commit `d59db13`. PR #9 digabung pada tanggal yang sama dengan merge commit `55b4724`.

- PR #1 menambahkan starter Sprint 0 dan PR #2 menambahkan alur HJK-001. Keduanya tetap merged di `main`.
- PR #4 menambah Dusk untuk pembuatan program, memperketat validasi tanggal, dan menyegarkan dokumentasi. PR ini merged pada 25 Oktober 2026 setelah CI lulus.
- PR #7 memperjelas proposal dan menyelaraskan catatan status/timeline. PR dokumentasi ini merged pada 25 Oktober 2026 di `d59db13`; CI run `40190337974` lulus.
- PR #9 menambahkan sumber serta hasil render 49 diagram rancangan, SQL schema-only, gambar skema dengan garis FK ke PK/UK, dan bab proposal yang sudah disegarkan. Merge commit `55b4724` masuk pada 25 Oktober 2026 setelah CI run `40194679835` lulus pada head `7de32cf`.
- PR #5 yang berisi revert PR #1 dan #2 ditutup tanpa merge. Branch revert tidak digunakan untuk pengembangan.
- PR #3 Rofii ditutup dengan perubahan yang diminta. PR pengganti #6 dibuka pada branch personal `rofii` dengan commit `22737f8`.
- Pada snapshot 25 Oktober, PR #6 CI-nya lulus pada run `40184824535`, tetapi branch dibuat dari `d683407`, sebelum PR #4, #7, dan #9 masuk. CI menjalankan Dusk halaman publik, bukan alur M04. PR #6 kemudian digantikan oleh PR #12; lihat kondisi terkini di awal dokumen sebelum mengambil tindakan.
- Branch lama `feature/HAP-16-jenis-pohon` masih dipertahankan sampai pemilik memastikan PR #6 aman dan tidak ada perubahan yang hilang. Jangan menghapus atau mengganti branch anggota saat PR pengganti belum diterima.
- Branch personal tetap `yoga`, `bitari`, `arif`, `wira`, dan `rofii`. Commit dan PR tetap mencantumkan key HAP kapital agar bisa ditautkan ke Jira.

## Pengujian dan kondisi implementasi pada snapshot 25 Oktober 2026

Stack aplikasi adalah Laravel 13, Filament 5, Blade, Vite, Eloquent, dan MySQL 8+. Panel manager `/app`, field staff `/petugas`, dan citizen `/warga` berbagi satu aplikasi. Policy dasar dan autentikasi sudah ada; fitur bisnis selain yang tercatat pada issue yang selesai tetap dikerjakan melalui PBI masing-masing.

CI run [40181326721](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/40181326721) lulus pada head PR #4 `7a5efae`. Hasilnya 11 tes Unit, 20 tes Feature dengan 99 assertions, dan 2 tes Dusk dengan 9 assertions. CI juga memeriksa Composer, migration/seeder SQLite dan MySQL, route panel, serta build Vite. Tes Dusk HJK-001 login sebagai manager, mengisi form Filament, memilih tanggal, menyimpan program Draf, dan memeriksa hasil pada daftar.

CI dokumentasi PR #7 juga lulus di [run 40190337974](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/40190337974). Run ini tidak menambah atau mengubah tes aplikasi.

CI PR #6 Rofii juga lulus pada head-nya, tetapi hasil itu tidak membuktikan alur jenis pohon lewat browser. PR tersebut berisi tes Feature, belum Dusk untuk M04, dan perlu diuji lagi setelah branch disinkronkan ke `main` terbaru. Tes aplikasi lokal tidak dijalankan pada database pemilik. `.env` dan database MySQL lokal tidak dibaca atau diubah.

## Hal yang masih perlu keputusan tim

1. Minta dosen memastikan apakah roster lima orang memenuhi ketentuan, karena PDF dan LMS menyebut jumlah anggota yang berbeda.
2. Tinjau kompleksitas fitur per anggota terhadap rubrik kelas. Jumlah sembilan story per orang saja belum membuktikan syarat tersebut.
3. Sepakati data contoh dan urutan integrasi untuk dependensi antar modul sebelum story terkait mulai dikerjakan.
4. Pada snapshot 12 November, pemilik branch Rofii, Arif, dan Bitari diminta mempertahankan commit unik dari PR #12/#14/#15 yang ditutup tanpa merge, menyinkronkan `main`, menyelesaikan konflik, memperbaiki temuan review yang masih berlaku, lalu membuka PR pengganti. Setiap PR perlu tes dan CI baru pada head terbaru. Saat itu PM menerima dan menggabungkan PR. Kebijakan tersebut diganti pada 19 November: PM memberi approval, lalu pemilik PR menggabungkan setelah seluruh gate lulus.

Audit tidak mengubah waktu kerja aktual dan tidak menjalankan migration pada database pemilik.
