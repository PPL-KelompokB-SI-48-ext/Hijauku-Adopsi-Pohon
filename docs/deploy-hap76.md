# Rilis Hijauku ke home-server

Runtime memakai Docker Compose pada Ubuntu. Aplikasi terhubung ke Prisma PostgreSQL melalui TLS. Folder server memuat file Compose, skrip rilis dan penjadwalan, serta `runtime.env` yang hanya dapat dibaca oleh pengguna deploy. Volume `private-files` menjaga bukti unggahan tetap tersedia ketika aplikasi diganti.

## Alur rilis

1. CI memeriksa perubahan pada `main`, termasuk migrasi, Feature dan Dusk. Setelah run push `main` lulus, workflow **Publish Hijauku image** membangun satu image Linux amd64 di GitHub.
2. Workflow mencoba migrasi PostgreSQL 17 pada database sementara yang terisolasi di runner GitHub, bootstrap dengan cache, `/up`, `/login`, satu aset di dalam image, serta penulisan sesi database. Setelah lulus, workflow menerbitkan image dengan tag SHA commit. Tag `main` diperbarui jika commit tersebut masih menjadi head.
3. Server memilih prerelease GitHub hijauku-deploy-SHA terbaru berdasarkan published_at (bukan urutan respons API), memverifikasi CI push main yang sukses, lalu menarik digest GHCR. Jika metadata rilis menyertakan checksum arsip karena paket privat, server langsung memakai arsip image yang sama dari release dan memverifikasi SHA-256 arsip serta digest konfigurasi image (termasuk Docker 29/containerd). Server memegang satu lock selama pemeriksaan dan penerapan rilis. Aplikasi dibatasi 1 CPU dan 1 GB RAM.
4. Skrip membuat backup PostgreSQL schema public dan memverifikasi daftar isi backup dengan pg_restore sebelum menjalankan `artisan migrate --force` menggunakan image baru sebelum mengganti container aplikasi. Jika migrasi gagal, container lama tetap berjalan bila sebelumnya sudah aktif. Jika startup atau pemeriksaan login gagal, skrip mencoba mengembalikan image terakhir yang sehat. Status rilis dicatat menggunakan digest.

Repositori publik memakai runner GitHub untuk build. Server menggunakan pemeriksaan release berkala dari jaringan keluar. Cara ini tidak memerlukan runner GitHub, webhook publik, atau koneksi SSH dari GitHub ke komputer rumah. Konfigurasi server memakai image yang dapat ditarik oleh akun server. Untuk GHCR privat, image publik dari kode repo publik dikirim melalui aset release yang checksum-nya diverifikasi. Tidak diperlukan PAT luas pada server. [GitHub Container Registry](https://docs.github.com/en/packages/working-with-a-github-packages-registry/working-with-the-container-registry)

## Persiapan server dan tunnel

- Pasang `deploy/compose.yaml`, `deploy/release.sh`, `deploy/image-config-digest.py`, dan `deploy/schedule.sh` ke satu folder server. Isi `runtime.env` dari template melalui akses privat. Buat APP_KEY yang kuat satu kali dan pertahankan saat mengganti image.
- Pastikan Docker network `genfity-edge` sudah dipakai Cloudflare Tunnel dan port host `127.0.0.1:8074` tersedia. Jalankan `./release.sh`. Cek health container, log, dan respons login pada loopback.
- Di Cloudflare, arahkan hostname `hijauku.genfity.my.id` ke `http://hijauku-web:80` pada tunnel yang terhubung dengan jaringan tersebut. Periksa HTTPS, login, dan aset. Aplikasi hanya mempercayai header skema HTTPS melalui konfigurasi proxy untuk deployment ini. [Cloudflare Tunnel](https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/routing-to-tunnel/)
- Pastikan python3 dan image klien postgres:18-alpine sudah tersedia di server untuk backup. Jalankan release.sh setiap dua menit dan schedule.sh tiap menit dari crontab pengguna deploy. Backup berada pada folder backups yang privat; uji restore pada database terpisah. Laravel Scheduler diperlukan untuk pemeriksaan kedaluwarsa adopsi. Jika digest pernah gagal, periksa log dan jalankan `./release.sh --retry` setelah masalah dibereskan.
- Buat akun pengujian dengan kata sandi unik pada staging yang sudah disetujui. Uji alur pengelola, petugas, dan warga, termasuk akses bukti privat dan persistensi setelah restart. Akun demo lokal tidak boleh dipakai pada URL publik.

## Migrasi dan pemulihan

Gunakan koneksi direct Prisma untuk migrasi dan pastikan `sslmode=require`. Uji setiap perubahan skema dengan PostgreSQL di CI. Siapkan cadangan dan uji pemulihannya sebelum migrasi berisiko pada database yang sudah berisi data. Selama pergantian image, skema baru harus tetap kompatibel dengan aplikasi lama. Pemulihan image tidak melakukan rollback skema secara otomatis. [Koneksi Prisma Postgres](https://www.prisma.io/docs/postgres/database/connecting-to-your-database)

Jika diagnosis membutuhkan perpindahan versi manual, ambil digest sehat dari `current-image` atau catatan rilis, verifikasi kompatibilitas skemanya, lalu jalankan `docker compose up --pull never -d --wait app` dengan `HIJAUKU_IMAGE_REF` menunjuk digest itu. Pengembalian data dilakukan terpisah dari cadangan memakai prosedur restore yang sudah diuji.

## Memakai database Prisma dari PC

Set `DB_CONNECTION=pgsql` dan `DATABASE_URL` pada `.env` lokal. Gunakan URL dari pengelola rahasia. Jika sebelumnya ada `DB_URL`, kosongkan atau hapus pengaturan itu karena ia diprioritaskan oleh Laravel. Simpan nilai URL hanya pada konfigurasi lokal. Dari PowerShell, jalankan `.\scripts\serve-prisma.ps1` agar PHP memuat `pdo_pgsql` dan `intl` untuk proses ini.

PC dan server yang memakai URL database yang sama melihat data yang sama saat menyimpan. Database MySQL lama dan berkas bukti privat lokal tetap merupakan sumber terpisah. Pemindahan isinya perlu ekspor, impor, dan verifikasi tersendiri. Jalankan migrasi dari server rilis dan gunakan SQLite terisolasi untuk tes lokal.
