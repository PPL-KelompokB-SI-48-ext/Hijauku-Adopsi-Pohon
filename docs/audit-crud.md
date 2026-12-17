# Cara mengubah data Hijauku

Panduan pengelola untuk M01-M15, 17 Desember 2026. Koreksi ini mengikuti permintaan PM saat UAT HAP-69. Nomor dan isi 45 cerita awal tetap sama.

## Contoh demo Program Penghijauan

1. Masuk sebagai pengelola. Buka **Program Penghijauan**, pilih **Tambah Program**, isi nama, tujuan, dan tanggal akhir setelah tanggal mulai. Simpan sebagai draf.
2. Pilih **Edit** pada baris draf. Ubah tujuan, isi alasan, lalu simpan. Buka **Lihat** untuk membaca tujuan lengkap, pembuat, jumlah lokasi, serta waktu dan alasan perubahan.
3. Untuk mencoba **Hapus**, gunakan draf uji lain tanpa lokasi. Pembatalan menutup dialog. Konfirmasi beserta alasan menghapus draf dan menyisakan catatan di riwayat sistem.
4. Kembali ke draf pertama dan pilih **Aktifkan**. Periksa kembali tanggal sebelum mengonfirmasi. Pada program aktif hanya nama dan tujuan yang bisa dikoreksi.
5. Setelah tanggal akhir tercapai menurut waktu Jakarta, pilih **Selesaikan** lalu **Arsipkan**. Untuk demo satu sesi, pilih contoh program dengan periode yang sudah berakhir. Lokasi serta pohonnya tetap tersimpan.

## Aturan per modul

| Modul dan cerita | Yang bisa dilakukan | Batas perubahan |
| --- | --- | --- |
| M01 Program, HJK-001 sampai 003 | Buat, lihat, edit, aktifkan, selesaikan, arsipkan | Hapus hanya draf tanpa lokasi. Program selesai dan arsip hanya bisa dibaca, kecuali aksi arsip untuk yang selesai. |
| M02 Lokasi, HJK-004 sampai 006 | Tambah lokasi, cari per program, lihat, koreksi, hapus dengan alasan | Petak atau kegiatan yang terhubung mengunci program induk dan mencegah hapus. |
| M03 Petak, HJK-007 sampai 009 | Tambah, cek daya tampung, edit petak terbuka, tutup | Kode unik di lokasi yang sama. Jika ada pohon atau kelompok penanaman, kode terkunci dan petak tidak bisa dihapus. Kapasitas minimal satu dan tidak boleh kurang dari jumlah pohon. |
| M04 Jenis, HJK-010 sampai 012 | Tambah jenis, lihat catatan lengkap, pilih untuk inventaris, koreksi atau nonaktifkan | Hapus hanya jenis yang belum dipakai pohon. |
| M05 Penanaman, HJK-013 sampai 015 | Catat penanaman, lihat daftar pohon dan catatan lengkap, koreksi kelompok | Lepaskan keterkaitan sesuai aturan kelompok sebelum menghapus kelompok kosong. |
| M06 Inventaris, HJK-016 sampai 018 | Catat pohon, telusuri katalog, koreksi dan baca riwayat | Pertahankan identitas pohon yang punya transaksi. |
| M07 Kegiatan, HJK-019 sampai 021 | Buat dan edit draf, buka pendaftaran, atur kuota, tutup atau batalkan | Edit lengkap hanya sebelum ada pendaftar atau penugasan. Pembatalan menyimpan riwayat. |
| M08 Pendaftaran, HJK-022 sampai 024 | Warga mendaftar atau menarik pendaftaran. Pengelola mencatat dan mengoreksi kehadiran | Cek kuota dan pendaftaran ganda. Penarikan menyisakan status. |
| M09 Penugasan, HJK-025 sampai 027 | Tetapkan pohon dan petugas, konfirmasi, ubah penugasan | Petugas hanya menangani tugasnya. Simpan jejak pergantian. |
| M10 Permohonan, HJK-028 sampai 030 | Ajukan, baca alasan lengkap, setujui, tolak, atau tarik | Warga hanya bisa menarik permohonan sendiri sebelum keputusan. |
| M11 Kesepakatan, HJK-031 sampai 033 | Buat, baca seluruh ketentuan, terima, akhiri | Cegah dua alokasi untuk pohon yang sama. Gunakan penghentian dengan alasan. |
| M12 Masalah, HJK-034 sampai 036 | Kirim laporan, periksa bukti, tolak atau tugaskan, catat penyelesaian | Akses bukti mengikuti izin laporan. Pertahankan riwayat tindak lanjut. |
| M13 Rencana, HJK-037 sampai 039 | Buat, terbitkan, ubah prioritas, koreksi, batalkan | Hapus hanya draf tanpa realisasi dan wajib ada alasan. Rencana selesai atau dibatalkan terkunci. |
| M14 Realisasi, HJK-040 sampai 042 | Laporkan perawatan, periksa, kembalikan, koreksi | Pertahankan bukti privat dan jejak verifikasi. |
| M15 Pengamatan, HJK-043 sampai 045 | Catat ukuran, verifikasi, kembalikan atau koreksi | Perubahan hasil harus bisa ditelusuri. |

## Cara memeriksa perubahan

- Tes di database terpisah sesuai [panduan CI](ci-workflow.md). Jangan hapus data demo bersama untuk mencoba tombol.
- Jalankan `php vendor/bin/phpunit --testsuite=Feature --filter=ManagerCrudTest` untuk aturan perubahan, izin, data terkait, tampilan detail dan formulir lama. Tes SiteManagementTest dan CarePlanCreationTest memeriksa penghapusan beserta alasannya.
- Di database Dusk, jalankan ProgramCreationTest untuk membuat, mengubah, memeriksa riwayat dan menghapus draf. ProgramStatusWorkflowTest menguji sampai arsip. Dua alur ini terpisah supaya contoh yang dihapus tidak dipakai untuk aktivasi.
- Aksi memakai Filament dan Livewire. Layanan memeriksa ulang data yang dikunci sebelum perubahan. Catatan perubahan dan penghapusan memakai tabel `activity_logs` yang sudah ada. Tidak ada migrasi baru atau API REST tambahan.
- Pemeriksaan kode mencakup 15 modul. Tes klik yang mengubah data difokuskan pada program di lingkungan uji. Pemeriksaan situs demo memakai data yang sudah ada tanpa menyimpan perubahan.
