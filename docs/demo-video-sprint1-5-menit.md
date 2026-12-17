# Panduan Video Demo Sprint 1 - 5 Menit

Panduan ini untuk Yoga sebagai PM saat menjelaskan hasil Sprint 1 Hijauku. Gunakan bahasa sendiri dan tunjuk bagian layar yang disebut. Waktu tiap bagian sudah dibagi supaya semua anggota dan hasil utamanya kebagian.

## Inti yang perlu disampaikan

Sprint 1 menyelesaikan 30 story dari 10 modul, atau enam story untuk setiap anggota. Semua story dan task penutupan sprint tercatat Done di Jira, total 37 item: 30 story, lima persiapan PR personal, dan dua task integrasi/penutupan. Lima PR anggota sudah masuk ke `main` dan CI integrasi terakhir lulus.

| Anggota | Modul dan issue Jira | Hasil utama | Bukti integrasi |
| --- | --- | --- | --- |
| Yoga | M01 HAP-7/8/9, M02 HAP-10/11/12 | Catat, aktifkan, dan arsipkan program; catat lokasi, telusuri per program, dan catat perubahan beralasan | PR #17 untuk penyelesaian M01; PR #20 untuk M02, merge 11 November |
| Rofii | M04 HAP-16/17/18, M05 HAP-19/20/21 | Kelola acuan jenis pohon dan kelompok penanaman yang terhubung ke petak | PR #24, merge 19 November |
| Bitari | M07 HAP-25/26/27, M08 HAP-28/29/30 | Kelola kegiatan dan kuota; warga mendaftar, pengelola mencatat kehadiran | PR #30, merge 19 November |
| Arif | M10 HAP-34/35/36, M11 HAP-37/38/39 | Warga mengajukan adopsi; pengelola meninjau; kesepakatan diterima warga dan alokasi pohon dijaga | PR #28, merge 23 November |
| Wira | M13 HAP-43/44/45, M14 HAP-46/47/48 | Susun rencana perawatan; petugas mencatat realisasi dan pengelola memverifikasi atau mengembalikan dengan alasan | PR #29, merge 19 November |

Status di atas mengikuti audit Jira dan GitHub per 26 November 2026. Detail PBI, tanggal, dan commit ada di [laporan Sprint 1](https://docs.google.com/document/d/11YW8MAPMwOnCPbgLpMt_AEyWgURMUwXia4eRDxk-BHw/edit?tab=t.0) dan [audit Sprint 1](sprint-1-audit-uat-2026-11-26.md).

## Persiapan sebelum merekam

1. Pakai kode terbaru dari `main` yang sudah berisi PR Sprint 1. Jangan mengambil halaman atau fitur Sprint 2 yang belum masuk ke `main`.
2. Dari PowerShell di folder repository, jalankan `npm run build` setelah mengambil kode terbaru.
3. Jalankan script demo:

   ```powershell
   .\scripts\demo.ps1
   ```

4. Saat diminta, ketik persis `hijauku_demo`. Script membuat atau memperbarui database MySQL lokal khusus demo, menjalankan migration dan seeder, lalu membuka server di port 8001. `.env` yang sudah ada dipulihkan setelah script berhenti.
5. Buka <http://127.0.0.1:8001/login>. Ketiga akun memakai halaman masuk yang sama. Aplikasi mengarahkan pengguna ke panel sesuai role.
6. Sebaiknya masuk ke tiga akun sebelum merekam, masing-masing di profil browser atau jendela terpisah. Dengan begitu, Anda tidak perlu mengetik password berkali-kali. Jangan tampilkan password di rekaman.
7. Siapkan tab halaman yang akan ditunjukkan. Tutup tab Jira yang berisi informasi pribadi, terminal, dan notifikasi yang tidak perlu.

### Akun demo lokal

| Role | Email | Password | Panel setelah login |
| --- | --- | --- | --- |
| Pengelola | `pengelola@hijauku.test` | `demo-hijauku` | `/app` |
| Petugas lapangan | `petugas@hijauku.test` | `demo-hijauku` | `/petugas` |
| Warga | `warga@hijauku.test` | `demo-hijauku` | `/warga` |

Password tersebut khusus database demo lokal yang dibuat script. Jika password diubah melalui `DEMO_PASSWORD` pada `.env`, gunakan nilai yang berlaku di database demo Anda. Jangan pakai akun ini di server publik.

### Data yang otomatis tersedia

Seeder menyiapkan `Program Percontohan Hijauku`, `Lokasi Percontohan`, petak `PETAK-DEMO`, jenis `Jenis Pohon Demo`, kelompok `TANAM-DEMO-001`, pohon `POHON-DEMO-001`, dan kegiatan `Kegiatan Perawatan Demo` dengan kuota 20. Nama-nama ini adalah data contoh.

Seeder belum menyiapkan pendaftaran kegiatan, permohonan/kesepakatan adopsi, penugasan petugas, rencana perawatan, atau realisasi perawatan. Petugas dapat login, tetapi belum memiliki pohon yang ditugaskan. Untuk alur M10/M11, siapkan permohonan dan kesepakatan lebih dulu. Untuk M14, jangan menjanjikan demo langsung dari akun petugas sebelum ada data penugasan yang sesuai.

## Urutan dan naskah 5 menit

| Waktu | Layar dan langkah | Naskah yang bisa diikuti |
| --- | --- | --- |
| 0:00-0:20 | Beranda atau halaman pembuka aplikasi | "Halo, saya Yoga, PM tim Hijauku. Sprint 1 kami berfokus pada fitur inti untuk mencatat program penghijauan, pohon, kegiatan, adopsi, dan perawatan. Tim kami terdiri dari lima orang: saya, Rofii, Bitari, Arif, dan Wira." |
| 0:20-0:45 | Tampilkan ringkasan Jira atau slide hasil sprint | "Setiap orang menyelesaikan enam story dari dua modul utuh. Totalnya 30 story. Jira juga mencatat lima persiapan PR personal dan dua task integrasi, jadi ada 37 item Sprint 1 dan semuanya Done. Lima PR sudah digabung ke `main`; CI integrasi terakhir lulus." |
| 0:45-0:55 | Tunjukkan halaman login, lalu masuk sebagai pengelola | "Aplikasi memakai satu halaman login. Setelah masuk, pengguna diarahkan ke panel sesuai role." |
| 0:55-1:35 | Pengelola: Program Penghijauan lalu Lokasi Tanam | "Bagian saya mencakup M01 dan M02. Program menjadi data induk, lalu lokasi dicatat di bawah program. Pengelola bisa melihat periode dan status program, mencari lokasi, memfilter berdasarkan program, dan menjaga perubahan lokasi tetap tercatat." |
| 1:35-2:05 | Pengelola: Jenis Pohon lalu Kelompok Penanaman | "Rofii mengerjakan M04 dan M05. Jenis pohon menjadi acuan saat pohon dicatat. Kelompok penanaman menghubungkan tanggal dan petak dengan pohon yang ditanam, jadi asal data pohon bisa ditelusuri." |
| 2:05-2:40 | Pengelola: Kegiatan Lapangan; bila sudah disiapkan, tampilkan pendaftaran warga | "Bitari mengerjakan M07 dan M08. Pengelola membuat kegiatan dan mengatur kuotanya. Warga mendaftar dari panel warga; sistem memeriksa kuota dan mencegah pendaftaran ganda. Kehadiran dicatat pengelola setelah kegiatan berlangsung." |
| 2:40-3:25 | Tunjukkan permohonan dan kesepakatan adopsi yang sudah disiapkan | "Arif mengerjakan M10 dan M11. Warga memilih pohon yang tersedia dan mengirim permohonan. Pengelola meninjau permohonan, lalu membuat kesepakatan. Warga yang dituju membaca dan menerima kesepakatan. Sistem memeriksa alokasi agar satu pohon tidak memiliki adopsi aktif ganda." |
| 3:25-4:05 | Pengelola: Rencana Perawatan; gunakan bukti PR untuk alur realisasi bila data tugas belum tersedia | "Wira mengerjakan M13 dan M14. Pengelola menyusun rencana perawatan. Petugas mencatat pelaksanaan dan bukti jika ada; pengelola memverifikasi atau mengembalikan laporan dengan alasan. Data foto disimpan privat. Akun petugas demo belum punya penugasan, jadi alur realisasi perlu ditunjukkan dari bukti PR atau dijelaskan, bukan dicoba dengan data kosong." |
| 4:05-4:40 | Ganti cepat ke panel Petugas dan Warga yang sudah login di jendela lain | "RBAC memisahkan akses tiga role. Pengelola mengelola data operasional, petugas bekerja pada pohon yang ditugaskan, dan warga melihat pendaftaran serta adopsinya sendiri. Pembatasan tidak hanya mengandalkan menu; akses data juga diperiksa oleh aplikasi." |
| 4:40-5:00 | Kembali ke ringkasan / tutup dengan slide | "Kesimpulannya, 10 modul Sprint 1 sudah dikerjakan oleh lima anggota dan seluruh 37 item sprint berstatus Done. Pengembangan berikutnya melanjutkan modul Sprint 2, integrasi lintas modul, UAT, dan persiapan rilis. Terima kasih." |

## Cara menyiapkan alur yang belum ada di data seed

### M08 - Pendaftaran kegiatan

Kegiatan demo terbuka dan mulai satu minggu dari waktu seeder dijalankan. Sebelum rekaman, masuk sebagai warga dan daftarkan akun ke `Kegiatan Perawatan Demo`. Saat rekaman, tunjukkan status pendaftaran atau tampilan pengelola yang melihat peserta. Jangan merekam pencatatan kehadiran pada kegiatan yang belum berlangsung.

### M10/M11 - Permohonan dan kesepakatan adopsi

Sebelum rekaman, masuk sebagai warga dan ajukan permohonan untuk `POHON-DEMO-001`. Masuk sebagai pengelola, tinjau dan setujui permohonan, lalu buat kesepakatan. Biarkan kesepakatan menunggu penerimaan warga. Saat rekaman, tampilkan status itu pada panel warga lalu terima kesepakatan. Karena ini mengubah database demo, gunakan hanya `hijauku_demo`.

### M13/M14 - Rencana dan realisasi perawatan

M13 dapat ditunjukkan dengan membuat rencana pada pohon demo sebelum rekaman. M14 memerlukan pohon yang ditugaskan kepada petugas. Seeder saat ini tidak membuat penugasan, sedangkan pengelolaan penugasan ada di M09 Sprint 2. Untuk video ini, jelaskan alurnya dan gunakan bukti implementasi PR #29. Jangan membuat atau mengklaim data tugas petugas jika belum disiapkan pada database demo.

## Batas yang perlu dijaga saat menjelaskan

- Status Jira Done berarti story diterima dan kodenya sudah masuk melalui PR Sprint 1. Itu tidak berarti database demo otomatis berisi contoh untuk semua alur.
- Data seeder hanya untuk demo lokal, bukan data lapangan yang sudah diverifikasi.
- Jangan mengatakan semua alur lintas modul sudah diuji penuh. Audit UAT mencatat bahwa pengujian lintas modul dan beberapa alur lanjutan masuk pemeriksaan Sprint 2.
- Jangan menyebut aplikasi sebagai API REST. Fitur Sprint 1 memakai panel Filament/Livewire; Jira belum meminta API terpisah.
- Jangan menunjukkan password, data pribadi, `.env`, atau database development saat merekam.

## Bukti yang bisa dibuka saat ditanya

- Jira Sprint 1: <https://myogaadi1234567.atlassian.net/jira/software/projects/HAP/boards/4/backlog>
- PR Yoga M02: <https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/20>
- PR Rofii: <https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/24>
- PR Bitari: <https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/30>
- PR Arif: <https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/28>
- PR Wira: <https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/29>
- CI integrasi Sprint 1: <https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/45127557638>
