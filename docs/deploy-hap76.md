# Rilis Hijauku ke home-server

Runtime Docker memakai Prisma PostgreSQL melalui TLS. Windows dan staging memakai database yang sama; pengujian dan pemulihan cadangan memakai PostgreSQL terisolasi. Rahasia hanya berada pada `runtime.env` dan konfigurasi lokal, bukan GitHub. Volume `hijauku_private-files` dipakai bersama oleh kedua slot.

## Alur blue-green

- CI push main harus lulus sebelum GitHub membangun satu image. Smoke image memeriksa PostgreSQL, aset, login, dan sesi. Gate tambahan memulihkan cadangan sintetis, menguji migrasi atomik dan rollback blue-green sebelum image dipublikasikan.
- Server memilih prerelease terverifikasi dengan published_at dan ID terbaru setiap dua menit, mencocokkan SHA CI main yang sukses, digest konfigurasi dan checksum arsip. Jika GHCR privat, gunakan arsip yang sudah diverifikasi tanpa mencoba pull privat berulang-ulang. Tidak ada build aplikasi di server.
- HAProxy tetap hidup dan menerima trafik Cloudflare pada alias `hijauku-web:80`. Backend blue/green berada pada jaringan khusus, dengan IP tetap yang berasal dari subnet Docker. Monitor lokal di `127.0.0.1:8076`. Runtime map dipindahkan tanpa restart/reload proxy. Header `X-Hijauku-Slot` menunjukkan slot yang melayani permintaan.
- Backup Prisma public schema diverifikasi, kemudian migrasi diperiksa dan diterapkan dengan satu transaksi PostgreSQL. Kandidat harus lulus Docker health, health backend dan probe /up serta /login sebelum pergantian. Verifikasi HTTPS publik setelah switch mencakup HTTP 200 pada /up, /, dan /login dengan slot konsisten dan header X-Hijauku-Revision dari image immutable; kegagalan memicu pengembalian trafik ke slot lama yang telah diverifikasi. Job terpisah Verify home-server deployment memeriksa SHA publik yang sama. Publish berhasil tidak berarti deploy live berhasil.
- Backend lama dihentikan setelah HAProxy melaporkan tiga pemeriksaan berurutan tanpa sesi aktif. Jika belum drain, pertahankan kedua backend sampai cron berikutnya; jangan hentikan paksa. Slot aktif 1 vCPU/1 GiB; selama overlap masing-masing .5 vCPU/512 MiB. Router dibatasi .1 vCPU/64 MiB. Backup/migrasi memakai container sementara dengan batas tersendiri.
- Scheduler memakai slot aktif dan lock deployment yang sama. Hanya satu scheduler berjalan. `current-image`, `previous-image`, `failed-image` dan runtime map mencatat hasil; jangan mengedit file status secara sembarangan.

## Migrasi dan rollback

Untuk deployment rolling, semua migrasi baru harus direview sebagai perubahan expand/backward-compatible (tidak menghapus, mengganti nama, atau mempersempit data yang masih dibutuhkan versi lama). Tambahkan nama file migrasi tanpa ekstensi dan SHA-256 file ke `deploy/migration-policy.json` setelah review. Hash berubah jika isi migrasi berubah; migrasi tanpa persetujuan ditolak. Migrasi yang memakai koneksi lain atau nontransactional juga ditolak. Jangan melakukan commit manual, operasi eksternal, atau migrasi lintas database dalam migration. Perubahan kontrak destruktif memerlukan rencana terpisah setelah seluruh versi lama berhenti.

`atomic-migrate.php` menahan advisory lock PostgreSQL, menetapkan lock timeout dua detik dan statement timeout 60 detik, dan membungkus seluruh batch dalam satu transaksi. Jika gagal, perubahan skema dan ledger batch dibatalkan. Aplikasi lama tetap hidup. Setelah commit berhasil, rollback aplikasi tidak menjalankan down migration atau restore ke database bersama; perubahan yang kompatibel dipertahankan. Restore ke database aktif secara otomatis dilarang karena dapat menghapus write baru. Untuk pemulihan darurat, hentikan penulisan dari Windows dan staging, pulihkan backup ke target terisolasi, periksa hasil, lalu lakukan cutover secara terencana.

### HAP-69: pemulihan pembatalan kegiatan

Status penugasan `cancelled` tidak memerlukan perubahan skema, tetapi image sebelum HAP-69 tidak memenuhi kontrak data baru: edit dari versi lama bisa mengaktifkan tugas yang sudah batal. Jangan arahkan trafik ke image lama atau jalankan worker lama yang masih bisa menulis database setelah status itu dipakai. Jangan restore database bersama sebagai pengganti rollback.

1. Rilis pertama adalah rilis kompatibilitas: pembatalan kegiatan dijeda secara default di produksi maupun staging. Pastikan `HIJAUKU_ACTIVITY_CANCELLATION_ENABLED=false` di lingkungan slot baru dan verifikasi nilai efektifnya setelah start; yang dijeda adalah pembatalan kegiatan baru, bukan pembatalan pendaftaran warga. Selama versi lama masih dapat menerima trafik atau menulis ke database, jangan aktifkan penulisan status baru.
2. Uji slot aktif dan target pemulihan berbasis **image yang sudah membawa pengaman HAP-69**, dengan digest immutable dan satu database sintetik bersama. Terbitkan/siapkan slot kompatibel sebagai target pemulihan; jangan ubah paksa metadata slot lama. Ingat bahwa mengedit file env tidak mengubah container yang sudah berjalan: konfigurasi harus dibaca oleh container yang dibuat ulang lewat prosedur operator.
3. Saat menguji switch, buat penugasan `cancelled` di versi aktif, beralih ke slot kompatibel dengan pembatalan dijeda, lalu verifikasi status/riwayat, penolakan konfirmasi/edit lama, dan alur normal penugasan pada kegiatan aktif. Verifikasi juga bahwa target pemulihan tidak membuat pembatalan parsial. Jika rilis tidak bisa dilayani oleh slot kompatibel, gunakan image perbaikan yang mempertahankan pengaman; jangan gunakan image pre-HAP-69.
4. Sesudah rilis kompatibilitas stabil, jalankan rollout kedua untuk menyiapkan target rollback kompatibel. Verifikasi asal image pada kedua slot serta metadata current/previous dan bahwa auto-rollback tidak lagi mengarah ke image pre-HAP-69. Pastikan klien lain yang menulis ke database bersama juga tidak memakai build lama. Jangan mengubah metadata status secara manual. Cek secara baca-saja apakah ada penugasan aktif pada kegiatan yang sudah dibatalkan sebelumnya; rekonsiliasi historis harus direncanakan terpisah apabila ada. Baru setelah lolos, aktifkan pembatalan dan uji ulang. Jangan ubah data produksi dari tes.

#### Rilis kedua: jadikan rilis kompatibilitas pertama cadangan

- Rilis kompatibilitas pertama sudah terbit sebagai `26bcf389f3d403cca8d9fc1b10f7a5391be4ffce`. Selama cadangan yang tercatat masih sebelum commit ini, pertahankan fitur pembatalan kegiatan dalam mode jeda.
- Publikasikan revisi kedua lewat CI dan controller blue-green biasa, tanpa mengaktifkan fitur. Setelah verifikasi publik berhasil, controller mencatat image yang sebelumnya aktif sebagai `previous-image`. Jangan mengganti isi `current-image`, `previous-image`, atau peta HAProxy secara manual.
- Bukti untuk tahap ini: tiga rute HTTP memberi 200 dengan revisi kedua dan slot yang sama; `current-image` cocok dengan revisi kedua; `previous-image` mengarah ke rilis pertama yang sudah dilengkapi pengaman; digest/image itu masih tersedia. Ini tidak sama dengan mengalihkan trafik produksi sebagai tes.
- Periksa ulang konfigurasi penulis database lain dan jumlah tugas aktif pada kegiatan yang sudah batal sebelum keputusan aktivasi. Aktivasi adalah perubahan tersendiri. Gunakan fixture dummy untuk pemeriksaan alur Pengelola dan Petugas; jangan membatalkan kegiatan nyata untuk smoke test.

## Instalasi dan pemeriksaan

Simpan salinan file release/schedule lama. Pasang `ha-runtime.sh`, `atomic-migrate.php`, `bootstrap-ha.sh`, `verify-ha.sh` dan `image-config-digest.py` dari folder deploy. Pastikan HAProxy image sesuai digest di ha-runtime.sh dan postgres:18-alpine tersedia. Untuk migrasi origin lama, letakkan release.sh dan schedule.sh baru pada folder bundle terpisah, lalu jalankan `./bootstrap-ha.sh /path/to/bundle`. Skrip memegang lock, memulai blue dengan image aktif, memverifikasi router, menambahkan alias Cloudflare, mengeluarkan legacy dari jaringan, serta menginstal controller baru. Jika initial cutover gagal, skrip mengembalikan origin lama. Pergantian origin pertama mungkin masih memutus koneksi lama; deployment setelahnya tidak me-reload router. Router, host, tunnel, dan database masih single point of failure.

Cron tetap menjalankan release.sh setiap dua menit dan schedule.sh setiap menit dengan lock. Cek `docker ps --filter name=hijauku`, `curl -fsS -D - -o /dev/null https://hijauku.genfity.my.id/up`, `release.log` dan `schedule.log`. Jika rilis ditolak, selesaikan sebab gagal dan gunakan `./release.sh --retry`. Jangan menjalankan compose lama setelah cutover.

`verify-ha.sh` menguji restore backup, penolakan migrasi tanpa review, kesalahan SQLSTATE 22012 di batch kedua (DDL dan ledger pertama harus hilang), migrasi yang berhasil, switch dua slot, penolakan sebelum start dan kegagalan gate pasca-switch. Continuous probe harus menghasilkan hanya HTTP 200. Test menggunakan network dan volume sendiri; hapus setelah selesai. Tidak menyentuh Prisma asli. Server tidak punya image build atau kredensial CI.

## PC development

Set `DB_CONNECTION=pgsql`, `DATABASE_URL` Prisma dan SSL require di .env privat; jangan simpan rahasia di Git. Jalankan `scripts/serve-prisma.ps1`. Jangan menjalankan migrate:fresh atau test pada Prisma bersama. Database lokal dan server berbagi data, tetapi file upload Windows bukan volume server. Lakukan migrasi melalui controller rilis.

### Kompatibilitas jaringan Docker

Jaringan backend baru menggunakan subnet eksplisit 172.30.254.0/28 agar IP statis slot didukung pada Docker 28 dan 29. Jika bentrok dengan jaringan yang sudah ada, tetapkan HA_BACKEND_SUBNET ke subnet IPv4 privat /28 yang belum digunakan sebelum bootstrap. Jaringan backend yang sudah berjalan tidak diubah. Pengujian terisolasi menggunakan subnet terpisah 172.31.254.0/28 (dapat diganti melalui HA_TEST_BACKEND_SUBNET).

### Pemulihan saat slot aktif tidak sehat

Jika origin / dan /login gagal sementara /up berhasil, jangan melewati gate active backend atau menjalankan migrasi paksa. Gunakan diagnostics baca-saja dari akun operator yang sah: `sh deploy/status.sh` (setelah menyalin script ke host yang diizinkan). Periksa exception Laravel, SQLSTATE, status route, revisi image dan slot. Script hanya mengeluarkan kategori error, bukan isi log atau rahasia. Jika perlu detail exception, admin meninjau dan meredaksi pesan secara lokal. Pulihkan koneksi/configuration aplikasi atau uji image yang sudah kompatibel dengan schema pada slot kandidat melalui prosedur pemulihan yang direview. Jangan otomatis restore database bersama. Controller host harus diperbarui dengan bundle deploy yang direview; merge kode tidak otomatis memperbarui controller lama. Jangan mengklaim perbaikan aktif sampai origin dan HTTPS publik lulus.
