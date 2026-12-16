# Demo Sprint 2

Gunakan tiga profil peramban terpisah agar sesi pengelola, petugas, dan warga tidak saling menggantikan. Semuanya masuk lewat `/login`. Kata sandi diberikan langsung oleh PM.

| Akun simulasi | Halaman awal | Contoh untuk dicoba |
| --- | --- | --- |
| pengelola@hijauku.test | /app | Buka Petak Tanam. CEM-A berisi 9 dari 10 pohon. CEM-B kosong. |
| petugas@hijauku.test | /petugas | Buka Penugasan Lapangan. CEM-03 menunggu konfirmasi. |
| warga@hijauku.test | /warga | Buka Adopsi Saya. CEM-01 aktif, CEM-02 menunggu persetujuan. |

## Urutan demo

1. Pengelola membuka Taman Cempaka dan menunjukkan kapasitas petak. Jika ingin menunjukkan alur arsip, gunakan Taman Baca yang periodenya sudah berakhir. Kebun Sekolah masih draf.
2. Di katalog warga, cari CEM-05 untuk contoh pohon yang tersedia. Di Adopsi Saya, buka tab kesepakatan. CEM-03 sudah disetujui dan menunggu pembuatan kesepakatan oleh pengelola. CEM-04 masih menunggu keputusan.
3. Di kegiatan warga, bedakan Rawat Taman Cempaka yang sudah didaftarkan dan Pantau Taman Cempaka yang masih bisa dipilih selama pendaftaran terbuka. Di panel petugas, lihat tugas untuk kegiatan yang sama.
4. Warga membuka laporan daun menguning di CEM-01. Pengelola dapat menunjuk petugas. Petugas dapat mencatat penyelesaian laporan penyangga CEM-02 yang sudah ditugaskan. Lampiran simulasi diberi tanda khusus.
5. Buka Pengamatan Pertumbuhan untuk CEM-01. Bandingkan dua catatan terverifikasi dan satu yang masih menunggu. Periksa juga realisasi perawatan CEM-02 di panel pengelola.

Tindakan seperti menyetujui, menutup, dan mengarsipkan mengubah status. Untuk latihan, cukup lihat detail lalu tutup modal. Data di atas adalah kondisi awal.

## Menyiapkan simulasi

Hanya gunakan basis data khusus demo yang sudah dicadangkan. Pastikan tiga akun di atas aktif dan perannya benar. Jangan jalankan migrasi ulang atau mengatur ulang akun untuk menambahkan contoh. Pada kontainer demo yang disetujui, jalankan satu kali:

```sh
docker exec -e HIJAUKU_REVIEW_SEED=yes "$app" php artisan db:seed --class=SprintReviewSeeder --force
```

`$app` adalah nama kontainer aplikasi aktif. Seeder menambahkan skenario melalui aksi aplikasi, tanpa mengganti kata sandi. Jika program Taman Cempaka - Simulasi Sprint 2 sudah ada, seeder berhenti. Menjalankannya lagi tidak mengulang demo atau memulihkan status. Jangan pasang perintah ini di alur deploy otomatis.
