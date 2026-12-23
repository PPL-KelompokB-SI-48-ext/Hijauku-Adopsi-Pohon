# Demo Hijauku untuk dosen

Naskah demo singkat hasil Sprint 1 ada di [panduan video 5 menit](demo-video-sprint1-5-menit.md).

Panduan ini menyiapkan akun dan data contoh di database lokal khusus `hijauku_demo`. Database kerja lain dan isi `.env` tidak diubah.

## Menyiapkan dan menjalankan demo

Pastikan MySQL lokal berjalan dan dependency proyek sudah dipasang. Dari PowerShell di folder repo, jalankan:

```powershell
.\scripts\demo.ps1
```

Script meminta konfirmasi dengan mengetik persis `hijauku_demo`, lalu membuat database tersebut jika belum ada, menjalankan migration dan seeder, serta membuka server Laravel. Perintah hanya mengarah ke MySQL lokal `127.0.0.1:3306`; nilai `.env` dipulihkan setelah script berhenti.

Script memeriksa ekstensi PHP `intl` sebelum menyiapkan database. Jika ekstensi belum aktif tetapi `php_intl.dll` tersedia pada instalasi PHP yang dipakai, script memuatnya untuk proses setup dan server demo tanpa mengubah `php.ini`. Jika `php_opcache.dll` tersedia, script juga mengaktifkan OPcache CLI agar Laravel tidak perlu mem-parsing ulang seluruh framework pada setiap request. Hentikan server lama dengan `Ctrl+C`, lalu jalankan ulang script agar optimasi ini berlaku.

Kalau hanya ingin menyiapkan database tanpa membuka server:

```powershell
.\scripts\demo.ps1 -SetupOnly
```

Setelah itu jalankan lagi `.\scripts\demo.ps1` untuk masuk ke database demo dan membuka server.

Server demo memakai port `8001` secara default agar tidak bertabrakan dengan layanan lokal lain yang memakai port `8000`. Halaman masuk: <http://127.0.0.1:8001/login>. Jika port `8001` juga terpakai, pilih port lain, misalnya `.\scripts\demo.ps1 -Port 8002`.

## Akun demo

Ketiga akun lokal ini memakai password `demo-hijauku`.

| Peran | Email | Panel setelah masuk |
| --- | --- | --- |
| Pengelola | `pengelola@hijauku.test` | `/app` |
| Petugas lapangan | `petugas@hijauku.test` | `/petugas` |
| Warga | `warga@hijauku.test` | `/warga` |

Gunakan satu URL masuk, yaitu `/login`. Aplikasi mengarahkan akun ke panel sesuai perannya. Akun dan password ini hanya untuk demo lokal, jangan dipakai saat deploy.

## Data contoh

Seeder membuat program percontohan yang aktif, lokasi dan petak contoh, jenis serta satu pohon contoh, dan satu kegiatan perawatan yang dibuka. Menjalankan seeder ulang akan memperbarui rekaman contoh bernama sama, tidak menghapus data lain.

Seeder belum membuat pendaftaran kegiatan, permohonan/kesepakatan adopsi, penugasan petugas, rencana perawatan, atau realisasi perawatan. Kode M08 sudah masuk ke `main` melalui PR #30, tetapi data seed tetap tidak berisi pendaftaran. Warga dapat mendaftar ke kegiatan demo yang terbuka; kegiatan dimulai satu minggu setelah seeder dijalankan, jadi jangan mencatat kehadiran sebelum kegiatan berlangsung.

Sprint 1 ditutup dengan 37 dari 37 item Jira berstatus Done. PR Sprint 1 anggota #20, #24, #30, #28, dan #29 sudah merged. Data seeder tetap data contoh, bukan data lapangan terverifikasi. Untuk menjelaskan M14, siapkan penugasan pada database demo atau gunakan bukti PR; akun petugas hasil seed belum memiliki pohon tugas. Lihat [panduan video 5 menit](demo-video-sprint1-5-menit.md) untuk alur demo, akun role, dan batas data seed.

## Membuat ulang aset antarmuka

Setelah mengambil perubahan UI terbaru, jalankan build aset sebelum demo:

```powershell
npm run build
```

Build terakhir berhasil pada branch `yoga` setelah disinkronkan dengan `origin/main`. Vite menampilkan peringatan opsional terkait paket `fontaine`, tetapi build tetap selesai.

## Jika setup gagal

- Pastikan MySQL berjalan di `127.0.0.1:3306` dan user database lokal boleh membuat schema.
- Jika halaman panel menampilkan pesan bahwa ekstensi PHP `intl` diperlukan, hentikan server lama dengan `Ctrl+C`, lalu jalankan ulang `.\scripts\demo.ps1` agar PHP server memakai ekstensi tersebut.
- Pastikan file `.env` lokal sudah ada serta berisi kredensial MySQL yang dapat dipakai. Script tidak menampilkan atau mengubah password database.
- Jika script menyebut konfigurasi Laravel masih di-cache, jalankan `php artisan config:clear` sendiri, lalu ulangi script.
- Jika Laravel melaporkan database tidak ditemukan, jalankan script demo lagi dan pastikan konfirmasi yang diketik tepat `hijauku_demo`.
- Jangan mengubah `DB_DATABASE` utama hanya untuk presentasi. Script memakai schema demo terpisah.
- Jika demo sudah tidak diperlukan, jangan hapus database sebelum memastikan isinya hanya data demo.
