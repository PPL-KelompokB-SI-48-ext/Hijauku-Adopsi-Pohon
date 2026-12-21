# Data demo staging

Data contoh digunakan untuk mencoba aplikasi bersama di staging. Datanya tersimpan di PostgreSQL yang juga dipakai konfigurasi lokal, sehingga perubahan melalui satu aplikasi terlihat pada aplikasi lain yang memakai database tersebut.

Akun demo tersedia untuk pengelola, petugas lapangan, dan warga dengan alamat `pengelola.demo@hijauku.test`, `petugas.demo@hijauku.test`, dan `warga.demo@hijauku.test`. Kata sandi dibuat terpisah dari repositori. Pada komputer Yoga, salinannya ada di `%LOCALAPPDATA%\Hijauku\staging-demo-password.txt`.

Data contoh mencakup program, lokasi, petak, jenis dan pohon, kegiatan, pendaftaran warga, penugasan petugas, dan rencana perawatan. Permohonan adopsi dan realisasi perawatan belum dibuat sebagai data awal.

Seeder [StagingDemoSeeder](../database/seeders/StagingDemoSeeder.php) dijalankan secara sengaja dengan `HIJAUKU_SEED_STAGING=yes` dan `HIJAUKU_STAGING_DEMO_PASSWORD` berisi sedikitnya 20 karakter. Seeder ini hanya untuk pembuatan awal dan akan berhenti jika akun atau penanda data contoh sudah ada. Kegagalan transaksi tidak memperbarui akun yang ada. Jangan menaruh kata sandi pada repositori.
