# Standar UI bersama — HAP-83

Audit dan implementasi 3 Desember 2026. Berlaku untuk beranda/login serta
panel Pengelola, Petugas Lapangan, dan Warga. Acuan: docs/ui-design.md,
mockup M01-M15 di docs/assets/mockups, dan acceptance criteria Jira.

## Kontrak UI

- Identitas: public/images/hijauku-logo.png (logo utama, utuh), dan
  hijauku-icon.png (favicon). Brand sheet hanya referensi, bukan logo UI.
- Warna, permukaan, teks, dan radius: resources/css/hijauku-tokens.css.
  Gunakan Inter lokal bawaan Filament; primary #15803d; latar #f8fafc.
- Layout publik memakai komponen Blade hijauku/public-layout, public-header,
  public-footer dan brand; jangan membuat salinan header/footer per halaman.
  Navigasi mobile harus bisa dibuka, ditutup, dan dipakai dengan keyboard.
- Panel memakai ConfiguresHijaukuPanel, sidebar 256 px, topbar 64 px,
  logo mobile dan identitas role yang sesuai, serta RoleNavigationWidget.
  Tautan hanya ke route yang tersedia dan diizinkan. Policy tetap pengaman.
- Tabel default 20 baris, opsi 20/50, pencarian berlabel, filter sesuai
  domain, tombol reset yang mengosongkan pencarian serta filter, badge
  berteks, aksi berikon dan label yang jelas. ResetTableControls dapat
  dipakai ulang; aksi bisnis tetap mengikuti acceptance dan policy.
- Form mempertahankan label, validasi, status/error, konfirmasi dan
  pembatasan akses. Tabel lebar boleh scroll di kontainer, bukan halaman.
- Hindari KPI, angka, status, menu, foto atau konten publik fiktif. Jangan
  menghapus aksi bisnis hanya untuk meniru gambar mockup.

## Batas integrasi

M01-M03 adalah lingkup Yoga. HAP-84 (M04-M06), HAP-85 (M07-M09),
HAP-86 (M10-M12), HAP-87 (M13-M15) terkait audit HAP-69. Pemilik modul
menerapkan standar ini pada komponen masing-masing; HAP-77-82 tetap
menangani temuan fungsional. Tidak mengambil alih branch anggota.

Guest dapat membaca beranda dan login. CTA menggunakan nama tujuan
sebenarnya, bukan menyamarkan anchor sebagai katalog. Warga terautentikasi
dapat menuju pengajuan adopsi dan kegiatan yang tersedia. Katalog/detail
publik menunggu integrasi M06 dan keputusan field yang boleh dipublikasi
(HAP-84); jangan membuka policy inventaris untuk guest.

Mockup tersimpan M01-M15 menjadi acuan visual; frame Stitch 16-25 belum
terverifikasi. Tidak menyatakan pixel-perfect atau seluruh UAT selesai.

## Verifikasi

Jalankan build frontend, PHPUnit Unit/Feature, dan Dusk pada database
SQLite pengujian yang terisolasi; jangan menjalankan seeder/migrasi uji
pada Prisma/shared database. Browser check mencakup desktop 1440 px dan
mobile 390 px, logo/font benar-benar dimuat, tidak overflow halaman,
akses role, navigasi mobile, serta search/reset/empty state M01-M03.
Uji juga lifecycle M01 dan operasi M02-M03 sesuai acceptance.
Screenshots dan JSON audit lokal disimpan di artifacts/hap-83-ui-2026-12-03
di workstation; bukan bukti bahwa staging telah menerima commit ini.
