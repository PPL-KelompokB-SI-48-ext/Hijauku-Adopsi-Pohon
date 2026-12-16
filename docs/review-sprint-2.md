# Hijauku | Bahan review Sprint 2

**Untuk tim dan dosen • 16 Desember 2026 • HAP-69 dan HAP-73**

Hijauku membantu warga ikut merawat pohon tanpa pembayaran. Pengelola perlu tahu pohon mana yang tersedia, siapa yang bertugas dan apa yang sudah dikerjakan. Petugas perlu bisa melaporkan kondisi pohon. Warga perlu tahu apakah permohonan mereka diterima dan bagaimana masalah pohon ditangani.

## Apa yang bisa diperagakan

Sprint 1 menyiapkan 10 modul. Sprint 2 menambahkan lima modul dengan 15 cerita pengguna. Jira mencatat seluruh 45 cerita selesai. Tugas integrasi dan pengujian dihitung terpisah.

| Pemilik | Dasar dari Sprint 1 | Hasil Sprint 2 | Bukti di GitHub |
|---|---|---|---|
| Yoga | Program, lokasi | M03 • HAP-13/14/15. Catat petak, pantau kapasitas dan kendalikan penutupan. | [#33](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/33), [#37](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/37) |
| Rofii | Jenis, kelompok penanaman | M06 • HAP-22/23/24. Catat pohon, cari pohon yang tersedia dan simpan jejak koreksi. | [#35](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/35) |
| Bitari | Kegiatan, pendaftaran | M09 • HAP-31/32/33. Tentukan pohon dan petugas, konfirmasi tugas, catat perubahan. | [#38](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/38), [#52](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/52) |
| Arif | Permohonan, kesepakatan | M12 • HAP-40/41/42. Warga atau petugas melapor, pengelola menilai dan petugas yang ditunjuk menyelesaikan masalah. | [#32](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/32) |
| Wira | Rencana dan realisasi perawatan | M15 • HAP-49/50/51. Petugas mengukur, pengelola memverifikasi, dan koreksi disimpan bersama riwayatnya. | [#36](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/36) |

## Dari antarmuka ke data

Satu aplikasi Laravel 13 melayani beranda Blade dan tiga panel Filament 5. Vite membangun aset. Setelah masuk, pengguna diarahkan sesuai perannya. Kebijakan akses dan pembatasan kueri tetap berlaku jika pengguna mengetik URL langsung. Dokumen bukti hanya diakses lewat pemeriksaan izin.

```mermaid
flowchart LR
    A[Pengunjung] --> B[Beranda]
    B --> L[Masuk]
    L --> M[Pengelola]
    L --> P[Petugas]
    L --> W[Warga]
    M & P & W --> F[Filament dan Livewire]
    F --> G[Otorisasi dan validasi]
    G --> D[Aksi dan transaksi]
    D --> DB[(PostgreSQL)]
    G --> S[Bukti privat]
```

Hubungan utama pada [skema tabel](database.md) mengikuti alur berikut. Lihat juga [migrasi](../database/migrations) untuk tipe kolom dan batasan yang dipakai aplikasi.

- [Program, lokasi, petak](diagrams/system-design/exports/erd-relations-01-program-sites-plots.png) dan [inventaris](diagrams/system-design/exports/erd-relations-02-tree-inventory.png). Satu lokasi memiliki banyak petak. Setiap pohon mengacu ke jenis dan petaknya. Kapasitas diperiksa ketika pohon ditempatkan.
- [Kegiatan](diagrams/system-design/exports/erd-relations-03-activities-registration.png) dan [penugasan](diagrams/system-design/exports/erd-relations-04-field-assignments.png). Warga mendaftar. Pengelola mencatat kehadiran. Peserta yang hadir tetap memakai kuota. Petugas mengonfirmasi atau menolak tugas.
- [Adopsi](diagrams/system-design/exports/erd-relations-05-adoption.png). Warga memilih pohon, mengajukan alasan dan menerima kesepakatan setelah disetujui. Alokasi aktif maupun yang menunggu penerimaan mencegah penawaran ganda.
- [Perawatan](diagrams/system-design/exports/erd-relations-06-care-workflow.png), [masalah](diagrams/system-design/exports/erd-relations-07-tree-issues.png) dan [pertumbuhan](diagrams/system-design/exports/erd-relations-08-growth-tree.png). Pengelola memeriksa bukti. Hanya hasil pengamatan yang sudah diverifikasi masuk ringkasan pertumbuhan.

## Pengujian dan hasil

[CI main 26bcf38](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/49840851846) lulus 15 Unit, 484 Feature dan 37 Dusk. Migrasi dan seeder diuji di SQLite, MySQL dan PostgreSQL. [Rilis yang sama](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/49841902018) lulus verifikasi lewat HTTPS. Setelah perubahan beranda, 15 tes Feature terarah lulus dengan 158 pemeriksaan. Angka ini tidak dijumlahkan dengan CI. Hasil akhir revisi beranda ditautkan di [HAP-69](https://myogaadi1234567.atlassian.net/browse/HAP-69).

| Skenario | Hasil dan cara memeriksa |
|---|---|
| Pengelola | Masuk ke /app, buka 15 menu. Periksa kapasitas di Petak Tanam. Dusk meliputi tambah petak, kapasitas, penutupan, koreksi inventaris, tindak lanjut laporan dan verifikasi pertumbuhan. |
| Petugas | Masuk ke /petugas, buka 6 menu. Dusk memeriksa bukti perawatan, pengukuran, koreksi, penyelesaian laporan dan riwayat tugas batal. |
| Warga | Masuk ke /warga, buka 5 menu. Dusk memeriksa katalog, pengajuan, penarikan, penerimaan kesepakatan dan pelaporan. Uji Feature juga memeriksa batas kepemilikan data. |
| Akses publik | Beranda menampilkan jumlah pohon, jumlah lokasi dari program aktif, jenis yang bisa diadopsi dan tanggal kegiatan terbuka terdekat. Cek tampilan kosong, halaman berikutnya, petak tutup dan alokasi tertahan. Kode internal, alamat, koordinat dan bukti tidak ditampilkan. |

Playwright membuka 31 halaman pada server, termasuk 3 dasbor, 26 menu, beranda dan login. Pada 1440 dan 390 piksel tidak ditemukan gambar gagal dimuat atau halaman yang lebih lebar dari layar. Tabel panjang memakai gulir mendatar di dalam tabel. Pemeriksaan server memakai akun demo dan hanya membaca data bisnis. Tes yang membuat, mengubah atau membatalkan data memakai basis data uji terpisah. Ini hasil pengujian tim, belum ada penilaian dari dosen.

## Temuan dan keputusan

- HAP-74 sampai HAP-76 mencakup alur arsip, stabilitas Dusk dan kesiapan server. HAP-77 sampai HAP-82 menangani masa berlaku kesepakatan, pasangan perawatan dan pohon, bukti foto, keterlambatan, perubahan status dan kuota. HAP-83 sampai HAP-87 menangani tampilan tiap kelompok modul.
- [PR #53](https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/53) menjaga penugasan saat kegiatan dibatalkan. Tes memeriksa tugas aktif ikut batal, riwayat bertahan dan formulir lama ditolak. Tidak ditemukan tugas aktif pada kegiatan batal saat pemeriksaan server. Aktivasi mengikuti [prosedur dua versi](deploy-hap76.md). Periksa status aktual di HAP-69 sebelum mendemokan pembatalan.
- Acuan beranda adalah [Frame 21](https://stitch.google.com/projects/162416937856577753). Logo memakai aset bersama. Katalog diringkas per jenis, data contoh dan klaim verifikasi dari desain tidak disalin. Detail per pohon dan pengajuan dibuka lewat panel warga. Tidak ada klaim seluruh layar identik per piksel.
- HAP-67 dan HAP-68 selesai diverifikasi setelah semua PR masuk. Urutan penggabungan aktual berbeda dari rencana. Empat anggota menggabungkan PR setelah persetujuan Yoga. PR Yoga tidak mendapat persetujuan diri sendiri. Tidak ada percakapan review terbuka pada enam PR utama.

## Demo lima menit

[Buka presentasi tujuh slide](presentasi-sprint-2.pdf). Beranda diambil dari uji lokal dan tangkapan layar panel memakai akun demo server, dengan data contoh pada saat pengujian.

Siapkan tiga profil peramban, masing-masing sudah masuk lewat [halaman masuk](https://hijauku.genfity.my.id/login). Gunakan akun demo dari koordinator. Tutup pengelola sandi, notifikasi dan tab pribadi sebelum merekam.

| Waktu | Pembicara dan langkah |
|---|---|
| 0:00 - 0:40 | Yoga membuka beranda. Jelaskan adopsi tanpa pembayaran dan klik Jelajahi Pohon. |
| 0:40 - 1:20 | Yoga membuka Petak Tanam. Tunjukkan kapasitas, jumlah terisi dan lokasi induknya. |
| 1:20 - 2:00 | Rofii membuka Inventaris Pohon. Bandingkan pohon tersebut dengan Katalog Pohon Tersedia di panel warga. |
| 2:00 - 2:40 | Bitari menunjukkan Penugasan Lapangan, lalu tugas yang diterima di panel petugas. |
| 2:40 - 3:20 | Arif membuka Laporan Masalah Pohon. Tunjukkan siapa yang dapat melapor dan siapa yang menetapkan tindak lanjut. |
| 3:20 - 4:00 | Wira membuka Pengamatan Pertumbuhan. Jelaskan pengukuran dan alasan pengelola perlu memverifikasinya. |
| 4:00 - 5:00 | Yoga memperlihatkan hasil CI dan batasan. Jika daftar kosong, tunjukkan keadaan kosong dan bukti tes. Jangan membuat aktivitas palsu di server. |

**Kesimpulan.** Tim bisa menelusuri satu pohon dari petak hingga perawatan dan laporan masalah. Untuk review, tekankan bagaimana kuota, alokasi dan hak akses menjaga data bersama. Catat masukan dosen setelah sesi beserta langkah untuk mengulangi masalah, pemilik dan hasil uji ulang.
