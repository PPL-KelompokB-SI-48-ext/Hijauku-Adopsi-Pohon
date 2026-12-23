# Panduan desain antarmuka Hijauku

## Pola daftar di tiga panel

Cari data lewat kotak pencarian. Pilih filter untuk langsung mempersempit hasil. **Atur Ulang** menghapus pencarian dan filter. Gunakan `ListControls::apply()` pada tabel baru yang memerlukan pola ini. Jika tabel punya aksi tambahan di bagian atas, sertakan `ResetTableControls::make()` saat menyusun aksi tersebut.

Daftar menampilkan 20 baris dan bisa diubah ke 50. Pada lebar di bawah 640 px, Filament menyusun tiap baris ke bawah dengan label kolom. Di layar yang lebar, kolom aksi tetap di kanan saat tabel digeser. Gunakan **Edit** atau **Hapus** hanya jika aturan modul dan hak akses mengizinkan. Untuk data yang sudah tercatat dalam riwayat, gunakan koreksi atau perubahan status yang disediakan modul.

## Sumber desain

Referensi utama adalah [Hijauku Admin UI Batch 01 di Stitch](https://stitch.google.com/projects/162416937856577753). Proyek yang diperiksa berisi 25 frame untuk beranda publik dan alur tiga peran. Frame 21 berjudul **Beranda Publik**; frame 24 memperlihatkan **Kesepakatan Saya (Warga, M11)**.

Arahan yang terlihat di kanvas Stitch menetapkan batas berikut:

- Antarmuka aktif hanya untuk M01-M15. Jangan menambahkan Artikel, Galeri, atau Usulan Aksi dari M16-M18 ke navigasi, sidebar, atau footer.
- Gunakan tiga area akses: Pengelola, Petugas, dan Warga. Panel role bukan pengganti pemeriksaan Policy dan kepemilikan data.
- Kondisi awal drawer, modal, accordion, dan split view harus tertutup. Aksi cepat tidak boleh menyamarkan status tugas atau perawatan.
- Label, status, dan nilai seed harus berasal dari kamus data yang disepakati, bukan teks sementara yang tampak seperti data produksi.

## Keadaan implementasi yang sudah diverifikasi

| Area | Implementasi sekarang | Batas saat ini |
| --- | --- | --- |
| Beranda publik | Frame 21, ilustrasi SVG, langkah partisipasi, katalog per jenis, tanggal kegiatan dan tautan sesuai peran | Nama jenis dan hitungan tersedia berasal dari petak terbuka di program aktif. Detail per pohon tetap di panel warga. Lihat HAP-69. |
| M01, Pengelola | Daftar, pembuatan draf, detail, edit, aktivasi, penyelesaian dan arsip. | Hapus hanya untuk draf tanpa lokasi. Edit program aktif terbatas pada nama dan tujuan. |
| M02, Pengelola | HAP-10-HAP-12 sudah masuk `main` melalui PR #20. Toolbar pencarian/filter dan tabel mengikuti bagian utama frame **M02 - Lokasi Tanam**. | Frame menampilkan kontrol filter lanjutan yang belum punya perilaku pada acceptance, jadi belum dibuat. Kode lokasi contoh tidak tersedia di skema; halaman memakai ID database sebenarnya. |
| M03, Pengelola dan Petugas | HAP-13 sampai HAP-15 masuk main lewat #33 dan #37. | Frame Petak Tanam mencakup daftar. Form dan detail mengikuti pola Filament bersama. |
| M04-M06, Inventaris | Jenis, kelompok penanaman, inventaris dan katalog warga sudah terintegrasi. | Beranda hanya merangkum ketersediaan. |
| M09, Penugasan | #38, #52 dan #53 mencakup penugasan dan pengamanan pembatalan. | Lihat catatan rilis sebelum mencoba pembatalan. |
| M07-M08, Pengelola dan Warga | HJK-019-HJK-024/HAP-25-HAP-30 sudah masuk `main` melalui PR #30. Pengelola mengatur kegiatan dan kehadiran; warga mendaftar atau menarik pendaftaran. | Petugas lapangan bukan pendaftar M08. Batas UI dan perilaku yang tidak ditetapkan Stitch mengikuti acceptance Jira. |
| M10-M11, Pengelola dan Warga | HJK-028-HJK-033/HAP-34-HAP-39 sudah masuk `main` melalui PR #28. Halaman warga memisahkan ringkasan permohonan M10 dan kesepakatan M11, dengan tabel berhalaman default 20. | Ringkasan Disetujui & Aktif menghitung kesepakatan aktif, bukan semua permohonan yang sudah disetujui. Klaim kewenangan yang belum memiliki sumber penerimaan tidak ditampilkan. |
| M13-M14, Pengelola dan Petugas | HJK-037-HJK-042/HAP-43-HAP-48 sudah masuk `main` melalui PR #29. | M15 masuk melalui #36. Pengukuran terverifikasi ditampilkan pada ringkasan. |
| Petugas dan Warga | Panel Filament `/petugas` dan `/warga` memakai shell, tema, breadcrumb, akun, dan pola keluar yang sama dengan panel pengelola. Resource bisnis tersedia sesuai peran di kedua sprint. | Panel tidak memberi izin otomatis. Periksa Policy dan kepemilikan data pada setiap fitur; layar tanpa frame Stitch memakai pola Filament bersama, bukan klaim 1:1. |
| M12, Pengelola, Warga, dan Petugas | HJK-034-HJK-036 melalui PR #32 menyediakan form dan daftar laporan warga/petugas, antrean tindak lanjut manager, serta aksi penyelesaian pada panel petugas. Aksi **Lihat** menampilkan uraian dan catatan lengkap untuk role yang diizinkan. | Warga hanya dapat memilih pohon dengan alokasi adopsi aktif; petugas hanya dapat melaporkan pohon tugasnya dan menyelesaikan laporan yang ditugaskan kepadanya. Manager dapat menolak laporan dengan alasan atau memilih petugas aktif dan menandai laporan ditangani. Bukti dapat diunduh oleh pelapor dan petugas yang ditugaskan setelah Policy mengizinkan. |

## Kesesuaian visual M01 dengan Stitch

Panel Filament sekarang memakai satu tema bersama yang mengikuti shell pada Stitch. Tema ini dipakai di `/app`, `/petugas`, dan `/warga`, supaya warna, ukuran navigasi, dan tipografi tidak berkembang berbeda antar panel.

| Bagian | Acuan bersama |
| --- | --- |
| Font | Inter untuk panel dan halaman publik |
| Warna utama | `#15803D`, hover `#14532D` |
| Latar isi | `#F8FAFC`; kartu dan sidebar `#FFFFFF` |
| Teks | `#131B2E`; teks sekunder `#64748B`; garis `#E2E8F0` |
| Sidebar | Lebar 256 px, putih, menu berjarak tetap, menu aktif berlatar hijau muda dengan teks hijau tua |
| Topbar | Tinggi 64 px, putih transparan, breadcrumb dan konteks akun |
| Konten | Lebar penuh, padding 24 px; layar kecil memakai padding 16 px |
| Komponen | Radius kartu 12 px, field 8 px, tombol 40 px, ikon sekitar 18 px |

Tema ada di `resources/css/filament/theme.css`; konfigurasi tiga panel dipakai ulang lewat `app/Providers/Filament/Concerns/ConfiguresHijaukuPanel.php`. Aset `public/images/hijauku-brand-sheet.png` adalah lembar berisi beberapa variasi logo, bukan file logo tunggal. Halaman login menampilkan bagian logo horizontal lewat kelas `hijauku-brand-logo`; jangan menambahkan teks nama merek kedua di sampingnya karena nama Hijauku sudah ada di dalam logo. Render hook Filament menambahkan label navigasi, breadcrumb topbar, serta nama dan peran akun tanpa mengganti perilaku autentikasi Filament. Untuk halaman baru, gunakan pola form, tabel, aksi, notifikasi, dan layout Filament yang reusable; hindari salin-tempel shell berbeda di tiap modul.

Shell mengikuti ukuran, warna, font, dan identitas utama pada frame, tetapi belum identik sepenuhnya. Sidebar hanya menampilkan halaman yang sudah punya Resource, dan topbar belum memakai tombol notifikasi/bantuan dekoratif dari beberapa frame. Menu yang belum punya halaman tidak dibuat sebagai tautan mati.

Pada M01, cari nama program atau gunakan filter status. **Lihat** menampilkan tujuan lengkap, jumlah lokasi, dan riwayat. Modal edit dan hapus mengikuti pola Filament bersama karena belum ada frame terpisah. Lihat [panduan CRUD](audit-crud.md) untuk contoh demo.

Pada M02, tabel memakai pencarian, filter program, pagination 20, dan aksi yang dibutuhkan story. Ikon lokasi, lencana program, serta chip koordinat sudah diberi treatment yang mendekati frame. Kontrol **Filter Lanjutan** belum dibuat karena belum ada kriteria Jira yang menjelaskan filter tambahan tersebut. Di ponsel, tiap lokasi ditampilkan dengan label dan aksi di bawah isinya. Form dan modal detail/edit belum punya frame Stitch sendiri, jadi tidak diklaim 1:1.

Untuk setiap story baru, periksa layar pada ukuran desktop dan ponsel, termasuk drawer sidebar, tabel, form, status kosong, dan pesan validasi. Tes satu layar tidak membuktikan seluruh aplikasi sudah responsif atau identik. Catat bukti visual per frame pada PR saat layar tersebut dikerjakan.

Pada 25 Oktober 2026, seluruh 25 frame diperiksa sebagai rancangan dan dirender untuk proposal/presentasi. Pemeriksaan mencakup identitas layar, aktor, scope, serta pemetaan PBI; ini belum merupakan tes responsif, aksesibilitas, interaksi, atau penerimaan UI aplikasi yang sudah diimplementasikan.

## Palet dan batas penerapan

| Warna | Penggunaan rancangan |
| --- | --- |
| `#15803D` | Hijau utama, tombol utama, dan menu aktif |
| `#14532D` | Hijau gelap untuk hover |
| `#B64C62` | Aksen sekunder pada frame tertentu |
| `#131B2E` | Teks utama |
| `#64748B` | Teks sekunder |
| `#F8FAFC` | Latar halaman |
| `#FFFFFF` | Sidebar, topbar, dan kartu |
| `#E2E8F0` | Garis pemisah dan batas field |

Nilai ini disalin dari kode frame Stitch yang dibagikan. Palet status tetap memakai warna sukses, informasi, peringatan, dan bahaya dengan label teks agar status tidak bergantung pada warna saja.

Gunakan komponen Filament reusable untuk Resource, form, tabel, modal, notifikasi, dan validasi. Untuk frame Stitch yang dipetakan ke story, samakan tampilan 1:1 pada bagian yang tercakup acceptance: struktur, jarak, ukuran, warna, font, ikon, dan hierarki. Catat perbedaan yang disebabkan batas acceptance atau ketiadaan frame. Jangan menambah perilaku yang belum tercantum di Jira hanya demi menyalin seluruh kontrol mockup. Halaman tanpa frame mengikuti tema dan komponen bersama; jangan menyatakan 1:1 tanpa frame pembanding. Status harus memiliki label, bukan mengandalkan warna saja.

M08 mengikuti HAP-28/HAP-30: warga mendaftar dan menarik pendaftaran sendiri; pengelola mencatat kehadiran pada HAP-29. Petugas menangani penugasan M09, bukan menjadi pendaftar M08. Dua teks lama pada presentasi dan satu uraian proposal dikoreksi agar tidak memperluas aktor tanpa requirement.

## Pemetaan seluruh modul untuk proposal dan video

| Modul | Pemilik | PBI / Jira | Frame yang ditunjukkan |
| --- | --- | --- | --- |
| M01 | Yoga | HJK-001-003 / HAP-7-9 | M01 Program Penghijauan |
| M02 | Yoga | HJK-004-006 / HAP-10-12 | M02 Lokasi Tanam |
| M03 | Yoga | HJK-007-009 / HAP-13-15 | M03 Petak Tanam |
| M04 | Rofii | HJK-010-012 / HAP-16-18 | M04 Jenis Pohon |
| M05 | Rofii | HJK-013-015 / HAP-19-21 | M05 Kelompok Penanaman |
| M06 | Rofii | HJK-016-018 / HAP-22-24 | M06 Inventaris Pohon |
| M07 | Bitari | HJK-019-021 / HAP-25-27 | M07 Kegiatan Lapangan |
| M08 | Bitari | HJK-022-024 / HAP-28-30 | M08 Pendaftaran Kegiatan |
| M09 | Bitari | HJK-025-027 / HAP-31-33 | Frame 25 Tugas Saya, petugas |
| M10 | Arif | HJK-028-030 / HAP-34-36 | Frame 23 Adopsi Saya, warga |
| M11 | Arif | HJK-031-033 / HAP-37-39 | Frame 24 Kesepakatan Saya, warga |
| M12 | Arif | HJK-034-036 / HAP-40-42 | M12 Laporan Masalah Pohon |
| M13 | Wira | HJK-037-039 / HAP-43-45 | M13 Rencana Perawatan |
| M14 | Wira | HJK-040-042 / HAP-46-48 | M14 Realisasi Perawatan |
| M15 | Wira | HJK-043-045 / HAP-49-51 | M15 Pengamatan Pertumbuhan |

Frame pengelola M09-M11 juga ada pada proposal. Frame 16 adalah login; 17-19 dashboard pengelola/petugas/warga; 20 katalog publik; 21 beranda; 22 detail pohon. Angka 16-25 adalah nomor layar, bukan modul bisnis baru M16-M25.

### M11 - Kesepakatan Saya, Warga

- Halaman kesepakatan yang mengikuti Frame 24 adalah `MyAdoptions` di `/warga/adopsi-saya`. Browser acceptance harus membuka halaman ini dan menampilkan satu kesepakatan menunggu agar kolom serta aksi Terima dapat diperiksa.
- Header memakai ikon perisai dan label **Kesepakatan & Komitmen**. Label ini tidak menyatakan kesepakatan sebagai dokumen legal resmi.
- Frame 24 juga menampilkan aksi Tolak, tetapi acceptance HAP-38 yang tercatat hanya mencakup penerimaan kesepakatan milik warga. Aksi dan transisi penolakan tidak disediakan sampai PM memperbarui acceptance Jira.
- Ringkasan M11 hanya tampil saat tab kesepakatan dipilih: berkas menunggu penerimaan dan total kesepakatan milik warga. Kartu informasi juga dibatasi pada tab tersebut; klaim verifikasi oleh Dinas Lingkungan, hak kunjungan, atau pendampingan yang belum memiliki acceptance tidak ditampilkan.
- Daftar memuat label Indonesia dan pagination default 20. Query, ringkasan, dan aksi hanya menampilkan data milik warga yang masuk.
- Dusk memeriksa fixture dengan permohonan draf, menunggu, disetujui, ditolak, serta kesepakatan menunggu, aktif, dan selesai. Tes juga memastikan kode pohon warga lain tidak tampil dan aksi Lihat membuka detail milik warga pada tab yang sesuai.
- Tangkapan layar 1920x1080 dan 390x844 dari fixture Dusk: [M10 desktop](assets/ui-comparisons/m10-adoptions-list-desktop.png), [M10 ponsel](assets/ui-comparisons/m10-adoptions-list-mobile.png), [M11 desktop](assets/ui-comparisons/m11-adoptions-list-desktop.png), dan [M11 ponsel](assets/ui-comparisons/m11-adoptions-list-mobile.png).

### M10 - Adopsi Saya, Warga

- Halaman `/warga/adopsi-saya` membuka tab permohonan. Tiga kartu mengikuti Frame 23: total permohonan, Disetujui & Aktif, dan Dalam Proses.
- Nilai Disetujui & Aktif dihitung dari kesepakatan berstatus `active`, sehingga permohonan yang disetujui tetapi masih menunggu penerimaan warga tidak ikut dihitung sebagai adopsi aktif. Total dan permohonan dalam proses dibatasi ke `requester_id` warga yang sedang masuk.
- Kartu informasi verifikasi dari frame tidak ditampilkan karena klaim tentang pihak berwenang dan sertifikasi belum dibuktikan oleh acceptance yang tersedia. Aksi tambahan pada mockup juga tidak dibuat tanpa acceptance.
- Tabel permohonan menampilkan label status dalam Bahasa Indonesia dan pagination default 20. Tes browser membuka detail permohonan melalui aksi Lihat, serta memastikan data pemohon lain tidak bocor.
- Tangkapan layar desktop dan ponsel ada pada tautan M10 di bagian M11 di atas.

### M12 - Laporan masalah pohon

- HJK-034/HJK-035 pada branch `arif` menyediakan daftar dan form di panel `/warga` serta `/petugas`, dan antrean tindak lanjut di `/app`. Halaman memakai shell dan komponen Filament bersama; detail form mengikuti pola Filament karena tidak ada frame form terpisah.
- Warga hanya dapat melaporkan pohon dengan alokasi dan kesepakatan adopsi berstatus aktif. Petugas hanya dapat melaporkan pohon yang ditugaskan ke akunnya.
- Foto wajib diunggah dalam format JPG, PNG, atau WebP dengan ukuran maksimal 5 MB dan disimpan privat. Unduhan hanya tersedia bagi pelapor atau petugas yang ditugaskan setelah Policy mengizinkan.
- Tingkat penanganan yang tersedia adalah Rendah, Normal, Tinggi, dan Mendesak. HJK-036 mengizinkan petugas yang ditugaskan mencatat penyelesaian laporan berstatus `in_progress`; catatan wajib dan laporan berubah menjadi `resolved`.
- HJK-035 mengizinkan manager menolak laporan `submitted` dengan alasan wajib, atau memilih satu petugas lapangan aktif dan mengubah status menjadi `in_progress`. HJK-036 menambahkan transisi akhir ke `resolved`; catatan dan perubahan status tercatat di `activity_logs`, lalu status serta catatan tampil pada daftar pelapor.
- Route unduh mencari laporan melalui `accessibleTo($actor)` lalu memanggil Policy `downloadEvidence`. Pelapor dan petugas yang ditugaskan dapat mengunduh bukti; petugas lain ditolak. Tes Feature mencakup kedua hasil tersebut.
- Aksi **Lihat** tersedia pada daftar warga, petugas, dan pengelola. Modal read-only menampilkan uraian lengkap serta catatan tindak lanjut atau alasan penolakan tanpa pemotongan. Aksi tetap memakai Policy `view`.
- Daftar pengelola mengikuti urutan kolom frame: pohon, pelapor, ringkasan masalah, tingkat penanganan, status, dan aksi. Pencarian, filter status, filter tingkat penanganan, dan reset tersedia. Nama petugas yang ditugaskan muncul sebagai keterangan pada status, bukan kolom terpisah.
- Perbandingan visual dilakukan pada 1920x1080 dan pemeriksaan layar kecil pada 390x844. [Tangkapan layar daftar desktop](assets/ui-comparisons/m12-tree-issues-list-desktop.png), [daftar ponsel](assets/ui-comparisons/m12-tree-issues-list-mobile.png), dan [detail ponsel](assets/ui-comparisons/m12-tree-issues-detail-mobile.png) berasal dari tes Dusk dengan data SQLite terisolasi.
- Tes browser memakai fixture dengan status Dilaporkan, Ditangani, Ditolak, dan Selesai untuk memeriksa label serta susunan baris pada desktop dan ponsel. Bagian utama daftar mengikuti susunan frame, tetapi belum identik 1:1. Filter status dan tingkat penanganan berjajar selama ruang cukup. Tombol **Segarkan** dan **Ekspor Data** belum termasuk dalam kriteria penerimaan. Di ponsel, tiap baris memiliki label kolom dan aksi sendiri.

Render yang dipakai pada presentasi tersedia di `docs/assets/mockups/`, dengan label data contoh. Diagram proposal ada di `docs/diagrams/`. Kolom/aksi dalam mockup adalah sasaran desain, bukan bukti migration atau workflow sudah tersedia. Misalnya prioritas M13 memerlukan migration HAP-44.

## Cara membawa frame ke kode

1. Catat nomor/judul frame Stitch dan tautkan ke HJK story serta modul M01-M15 di Jira.
2. Pastikan aktor, route/panel, aksi, status awal, kondisi kosong, validasi, dan hasil sukses/gagal cocok dengan acceptance criteria story.
3. Implementasikan tampilan di panel role yang tepat. Taruh Resource, Page, dan Widget dalam namespace panel masing-masing; jangan mengandalkan menu untuk mengamankan data.
4. Terapkan Policy, scope query, validasi field, dan service transaksi sebelum menghubungkan data nyata. `viewAny` saja tidak membatasi baris yang dikirim ke browser.
5. Pakai komponen, warna, jarak, dan hierarki yang konsisten dengan frame. Simpan aset proyek pada `public/images/` atau `resources/images/` dengan nama yang menjelaskan isinya.
6. Sertakan keadaan loading, kosong, error, berhasil, dan layar kecil. Jangan membuka modal/drawer otomatis tanpa tindakan pengguna.
7. Minta pemilik modul membandingkan hasil dengan frame Stitch pada PR; lampirkan tangkapan layar hanya jika diperlukan untuk menilai perbedaan visual.

## Pemetaan M01

- HJK-001 sampai HJK-003 memakai frame **M01 - Program Penghijauan** untuk halaman daftar di panel Pengelola.
- Frame menampilkan nama program, ringkasan tujuan, periode, status, dan area aksi. Tombol **Tambah Program** membuka alur pembuatan.
- Stitch tidak menyediakan frame formulir pembuatan program. HJK-001 memakai halaman CreateRecord Filament 5 dengan validasi di server. Formulir menggunakan tema bersama, tetapi susunan form tetap mengikuti komponen Filament dan belum memiliki frame pembanding khusus.
- HJK-002 dan HJK-003 juga memakai komponen standar Filament 5 pada daftar yang sama, karena tidak ada frame khusus untuk aktivasi atau pengarsipan. Modal mencatat alasan, sedangkan label status tetap terbaca tanpa mengandalkan warna. Kesesuaian visual akhir tetap diperiksa pada PR.

## Pemetaan M02

- HJK-004 sampai HJK-006 memakai frame **M02 - Lokasi Tanam** sebagai acuan daftar di panel Pengelola. Implementasi sudah masuk `main` melalui PR #20; gunakan riwayat PR untuk melihat perubahan dan commit merge.
- Halaman mengikuti urutan utama frame: judul dan keterangan, tombol tambah lokasi, pencarian, filter program, kolom nama lokasi/program/alamat/koordinat, aksi, dan pagination 20 baris. Pada lebar 390 px, data tiap lokasi tersusun ke bawah.
- Frame menampilkan kode seperti `SIT-BDG-001`, tetapi tabel `sites` tidak mempunyai kolom kode. Implementasi menampilkan ID database yang nyata dan tidak membuat kode contoh seolah-olah data resmi.
- Stitch hanya memberi frame daftar. Form tambah memakai halaman Filament; ubah dan detail memakai modal Filament dengan form yang sama. Karena tidak ada frame pembanding untuk ketiga tampilan itu, keduanya mengikuti komponen bersama tanpa klaim 1:1.
- Perubahan lokasi meminta alasan dan menyimpan aktor serta nilai sebelum/sesudah pada `activity_logs`. Penghapusan ditolak bila lokasi masih dipakai petak atau kegiatan. Tidak ada REST API baru karena acceptance HJK-004-HJK-006 memakai alur panel Filament/Livewire.

## Pemetaan M03

- HJK-007 sampai HJK-009 memakai frame **M03 - Petak Tanam**. Daftar HJK-007 di `/app/plots` memakai shell panel bersama, empat ringkasan kapasitas, pencarian kode, filter lokasi, tombol reset, tabel kapasitas dan jumlah pohon, indikator persentase, status, aksi lihat, serta pagination.
- HJK-007 menyediakan pencatatan petak dengan lokasi induk, kode unik pada lokasi, dan kapasitas bilangan positif. Kode disimpan dalam huruf kapital agar nilai seperti `a-01` dan `A-01` tidak menjadi dua kode berbeda. Validasi dilakukan di server, akses dibatasi ke pengelola, dan indeks unik database tetap menjadi perlindungan terakhir.
- HJK-008 menampilkan **Kapasitas per petak** di dasbor pengelola (`/app`). Setiap kartu memuat kode, lokasi, program, jumlah pohon, kapasitas, persentase dan status. Enam petak tampil per halaman. Tautan **Lihat semua petak** membuka daftar lengkap di `/app/plots`.
- Dasbor dan daftar memisahkan status petak dari jumlah pohonnya. Petak yang terisi mulai 90% hingga sebelum penuh mendapat tanda **Hampir penuh**, termasuk petak berstatus **Ditutup**. Peringatan memakai rasio asli sebelum pembulatan. Petak terbuka yang mencapai batas berstatus **Penuh**. Kapasitas total mencakup petak yang sudah ditutup. Hanya tempat kosong pada petak terbuka yang dihitung sebagai tempat tersisa.
- Pencatatan pohon tetap berada di panel petugas `/petugas`. Form hanya menawarkan petak yang terbuka dan belum penuh, lalu memeriksa ulang kapasitas di server dalam transaksi dengan penguncian petak. Ini mencegah dua pencatatan bersamaan melewati batas kapasitas. Tidak ada perubahan skema atau endpoint REST untuk HJK-008.
- Form tambah dan tampilan detail mengikuti komponen Filament bersama karena frame hanya menunjukkan daftar. Keduanya tidak diklaim 1:1 terhadap frame yang tidak tersedia.
- Tombol ekspor, ubah, tutup petak, dan hapus draf pada mockup belum termasuk perilaku HJK-007, jadi belum ditambahkan. Angka serta nama pada frame adalah data contoh, bukan data seed aplikasi.
- Pada layar kecil, ringkasan tersusun satu kolom dan data tiap petak tersusun ke bawah. Tes Dusk memeriksa pembuatan, penolakan kode duplikat, tampilan ringkasan, filter, dan lebar halaman ponsel.

## Batas scope dan penerimaan

- Beranda memakai hitungan aktual. Jangan memakai contoh angka, foto profil, atau klaim verifikasi dari mockup.
- Pekerjaan layar setelah starter harus menunjuk ke HJK story aktif. Detail interaksi M16-M18 menunggu keputusan scope dan tidak masuk implementasi sekarang.
- Satu layar diterima ketika tampilan, akses role, query kepemilikan, validasi, status kosong/error, dan acceptance criteria story selaras.
- Perubahan besar pada alur Stitch atau desain memerlukan pembaruan story/acceptance criteria dan catatan PR; perubahan arsitektur lintas modul dicatat sebagai ADR.
