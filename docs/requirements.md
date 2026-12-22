# Kebutuhan dan backlog Hijauku

Dokumen ini memisahkan aturan kuliah, roster proyek, dan backlog Jira. Jira menjadi sumber utama status, owner, sprint, dan tanggal issue.

## Tim dan jumlah story

| Anggota | Modul | Sprint 1 | Sprint 2 | Total |
| --- | --- | ---: | ---: | ---: |
| Yoga (PM) | M01-M03 | 6 | 3 | 9 |
| Rofii | M04-M06 | 6 | 3 | 9 |
| Bitari | M07-M09 | 6 | 3 | 9 |
| Arif | M10-M12 | 6 | 3 | 9 |
| Wira | M13-M15 | 6 | 3 | 9 |
| **Total** | **M01-M15** | **30** | **15** | **45** |

Jumlah story per anggota bukan bukti kompleksitas. Setiap modul tetap satu kelompok utuh berisi tiga story. Sprint 1 berisi dua modul per anggota; Sprint 2 berisi satu modul per anggota. Pemilik modul perlu memastikan sedikitnya satu fitur kompleksitas sedang/tinggi pada tiap sprint memenuhi rubrik kelas dan dapat diuji. Pemetaan modul tidak berarti semua dependensi lintas modul selesai di sprint yang sama.

## Rumus backlog

Setiap anggota memiliki tiga modul dan setiap modul memiliki tiga story/PBI: **3 modul × 3 story = 9 story per orang**. Dengan lima anggota, backlog aktif berisi **45 story**. Satu story adalah satu PBI; satu PBI tidak terdiri dari tiga modul.

ID kebutuhan HJK-001 sampai HJK-045 dan key Jira HAP-7 sampai HAP-51 sudah dipakai. Jangan menomori ulang key. Perubahan pemilik, sprint, atau tanggal dilakukan pada issue yang sama.

## Aturan kuliah dan konfirmasi

Bahan Ketentuan Proyek PPL menyebut kelompok 6-7 orang, sementara teks LMS Sprint 00 yang diberikan PM menyebut 5-6 orang. Roster proyek berisi lima anggota: Yoga, Bitari, Arif, Wira, dan Rofii. Konfirmasi dosen masih diperlukan untuk menyelesaikan perbedaan materi tersebut.

Ketentuan proyek meminta setiap orang mengerjakan setidaknya satu fitur kompleksitas sedang/tinggi pada setiap sprint formal, dengan minimal tiga PBI yang membentuk fitur tersebut. Sprint 0 adalah persiapan, bukan sprint formal development. Rencana di dokumen ini mengelompokkan tiga story setiap modul dalam satu sprint agar batas itu terlihat. Penetapan kompleksitas perlu dikonfirmasi pemilik modul saat refinement.

## Pembagian modul per sprint

| Anggota | Sprint 1 | Sprint 2 |
| --- | --- | --- |
| Yoga | M01 dan M02, 6 story | M03, 3 story |
| Rofii | M04 dan M05, 6 story | M06, 3 story |
| Bitari | M07 dan M08, 6 story | M09, 3 story |
| Arif | M10 dan M11, 6 story | M12, 3 story |
| Wira | M13 dan M14, 6 story | M15, 3 story |

Sprint 1 mengikuti kalender minggu 6-10, 19 Okt-22 Nov 2026. Rencana awal memakai minggu 6 untuk backlog/refinement dan menjadwalkan pengerjaan story mulai minggu 7 sampai minggu 9; minggu 10 disiapkan untuk integrasi, demo, review, dan retrospektif. Riwayat GitHub mencatat alur HJK-001 sudah masuk ke `main` lewat PR #2 pada 22 Oktober. Tes Dusk ditambahkan lewat PR #4, dan PM menerima HAP-7 pada 25 Oktober. HAP-16 dan HAP-25 juga berstatus In Progress pada akhir minggu 6, sebelum tanggal mulai rencana minggu 7. Pemilik perlu mencocokkan tanggal mulai Jira dengan waktu kerja sebenarnya; tanggal sprint tetap.

Sprint 2 mengikuti minggu 11-15, 23 Nov-27 Des 2026. Issue HAP-10 sampai HAP-51 dibagi per minggu dalam [jadwal mingguan](task-schedule.md). Tanggal kerja adalah target koordinasi, bukan actual time. Original estimate tetap usulan awal sampai disepakati pemilik modul.

Pembagian modul ini menjaga tiga PBI satu modul tetap di satu sprint. Atas keputusan PM, satu modul per anggota dimajukan utuh dari Sprint 2 ke Sprint 1 agar beban Sprint 2 berkurang. Beberapa modul yang dimajukan memakai data dari modul anggota lain yang masih dijadwalkan di Sprint 2. Sebelum coding, pemilik menyepakati model/field yang dipakai, seed/fixture untuk tes, dan urutan integrasi. Story diuji sesuai acceptance dengan fixture terisolasi bila alur induknya belum tergabung; jangan mengklaim alur lintas modul selesai sebelum integrasi Sprint 2. Pengujian lintas modul dilakukan pada HAP-69 setelah semua batch Sprint 2 masuk `main`.

## Epic aktif dan scope

| Jira | Isi | Modul |
| --- | --- | --- |
| HAP-1 | Fondasi dan infrastruktur | Sprint 0 |
| HAP-2 | Data dasar dan inventaris | M01-M06 |
| HAP-3 | Kegiatan dan penugasan | M07-M09 |
| HAP-4 | Adopsi dan masalah pohon | M10-M12 |
| HAP-5 | Perawatan dan pengamatan | M13-M15 |

HAP-6, yang dahulu menampung M16-M18, sudah dihapus permanen atas keputusan PM. Tidak ada story aktif untuk artikel, galeri, atau usulan aksi. Model/tabel yang masih ada di starter adalah scaffold rancangan awal, bukan bagian scope aktif.

## Katalog modul

| Modul | Area | Pemilik | Story |
| --- | --- | --- | --- |
| M01 | Program penghijauan | Yoga | HJK-001-HJK-003, HAP-7-HAP-9 |
| M02 | Lokasi tanam | Yoga | HJK-004-HJK-006, HAP-10-HAP-12 |
| M03 | Petak tanam | Yoga | HJK-007-HJK-009, HAP-13-HAP-15 |
| M04 | Jenis pohon | Rofii | HJK-010-HJK-012, HAP-16-HAP-18 |
| M05 | Kelompok penanaman | Rofii | HJK-013-HJK-015, HAP-19-HAP-21 |
| M06 | Inventaris pohon | Rofii | HJK-016-HJK-018, HAP-22-HAP-24 |
| M07 | Kegiatan lapangan | Bitari | HJK-019-HJK-021, HAP-25-HAP-27 |
| M08 | Pendaftaran kegiatan | Bitari | HJK-022-HJK-024, HAP-28-HAP-30 |
| M09 | Penugasan lapangan | Bitari | HJK-025-HJK-027, HAP-31-HAP-33 |
| M10 | Permohonan adopsi | Arif | HJK-028-HJK-030, HAP-34-HAP-36 |
| M11 | Kesepakatan adopsi | Arif | HJK-031-HJK-033, HAP-37-HAP-39 |
| M12 | Laporan masalah pohon | Arif | HJK-034-HJK-036, HAP-40-HAP-42 |
| M13 | Rencana perawatan | Wira | HJK-037-HJK-039, HAP-43-HAP-45 |
| M14 | Realisasi perawatan | Wira | HJK-040-HJK-042, HAP-46-HAP-48 |
| M15 | Pengamatan pertumbuhan | Wira | HJK-043-HJK-045, HAP-49-HAP-51 |
| M16 | Artikel lingkungan | - | Di luar scope aktif |
| M17 | Galeri kegiatan | - | Di luar scope aktif |
| M18 | Usulan aksi penghijauan | - | Di luar scope aktif |

Judul, tujuan, acceptance criteria, dan status story tetap dibaca dari Jira. Perubahan requirement harus memperbarui issue dan dokumen ini bila berdampak pada scope, owner, modul, atau hitungan.

## Koreksi saat UAT 17 Desember 2026

Batas perubahan data dan cara menguji setiap jenis aksi dijelaskan di [panduan CRUD](audit-crud.md). Gunakan panduan ini untuk demo. Catatan November di bawah merupakan riwayat pemeriksaan.

## Status pengerjaan yang diperiksa 11 November 2026

Setelah PR #20 merged pada 11 November, Jira memuat 45 story: 10 Done, 7 In Progress, dan 28 To Do. Yang Done: HAP-7/8/9/10/11/12 (M01-M02), HAP-25 (M07), dan HAP-43/44/45 (M13). Yang In Progress: HAP-16/17/18 (M04), HAP-26/27 (M07), dan HAP-34/35 (M10). Story lainnya To Do.

PR #12 (Rofii), #14 (Arif), dan #15 (Bitari) sudah ditutup tanpa merge. Branch personal masih menyimpan commit unik; pemilik perlu mempertahankannya, menyinkronkan `main`, meninjau catatan review yang masih berlaku, lalu membuka PR pengganti. Story hanya boleh Done setelah acceptance dan tes terpenuhi pada branch yang di-push, CI terbaru lulus, serta review dan penerimaan PM selesai. Di Sprint 1, HAP-62 sampai HAP-66 menandai PR personal tiap anggota siap ditinjau; HAP-71/HAP-72 adalah integrasi dan penutupan sprint oleh PM. Checklist sinkronisasi, konflik, UI, schema, dan CI disatukan di task integrasi, jadi HAP-70 dihapus. Di Sprint 2, 15 story selesai ditargetkan pada minggu 12 dengan dua story per orang di minggu 11 dan satu di minggu 12; HAP-67/HAP-68 integrasi minggu 13, HAP-69 UAT/deploy minggu 14, dan HAP-73 penanganan temuan/laporan/presentasi minggu 15. Due date lama yang lewat tetap menjadi riwayat sampai pemilik dan PM menyepakati replan; jangan mengubah tanggal atau work log demi menyamakan catatan.

Semua 45 story Sprint 1 dan Sprint 2 memakai instruksi teknis yang sama: ikuti frame Stitch yang dipetakan dengan komponen Filament reusable, verifikasi tampilan desktop dan ponsel, gunakan migration aman dan Policy/query ownership, serta buat API terpisah hanya bila acceptance memintanya. Rincian ada di deskripsi tiap issue Jira dan [panduan UI](ui-design.md).

## Menjaga backlog

- Acceptance criteria harus bisa diuji dan mencakup kasus berhasil, penolakan, role/ownership, serta transisi status yang relevan.
- Jangan pecah tiga story pembentuk satu modul ke dua sprint tanpa persetujuan PM dan alasan dependensi yang tercatat.
- Jika story tidak muat dalam sprint atau bergantung pada modul lain, bicarakan kontrak data dan acceptance sebelum coding.
- Sertakan key HAP pada commit dan PR agar Jira dapat menautkan Development work. Branch personal mengikuti panduan satu branch per anggota di [CONTRIBUTING.md](../CONTRIBUTING.md).
- Jangan memasukkan M16-M18 ke sprint aktif tanpa keputusan scope baru dan issue Jira yang sesuai.


### Pembatalan kegiatan dan penugasan (M07 → M09)

Saat Pengelola membatalkan kegiatan, tugas aktif berstatus Ditugaskan atau
Dikonfirmasi ikut menjadi Dibatalkan. Status tugas selesai dan ditolak serta
seluruh riwayatnya dipertahankan. Pembatalan, audit dengan alasan, dan notifikasi
dalam aplikasi untuk Petugas terkait disimpan dalam satu transaksi. Tugas yang
dibatalkan tetap dapat dilihat, tetapi tidak dapat dikonfirmasi, ditolak, atau
diubah lagi. Untuk melanjutkan pekerjaan, buat penugasan baru pada kegiatan
yang tidak dibatalkan. Tugas yang ikut dibatalkan tidak menghalangi koreksi
pohon lintas lokasi; penugasan aktif lain tetap berlaku.

Aturan ini tidak menulis ulang data lama. Jika ada penugasan berstatus aktif
pada kegiatan yang sudah dibatalkan sebelum perubahan ini, perlakukan datanya
sebagai kasus peninjauan terpisah, tanpa menghapus riwayat.
