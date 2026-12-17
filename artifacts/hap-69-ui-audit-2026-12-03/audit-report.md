# Audit UAT UI dan kesesuaian Stitch — HAP-69 — 3 Desember 2026

## Kesimpulan
HAP-69 belum siap ditutup. CI/Dusk dan staging sehat bukan bukti penerimaan visual. Audit dilakukan read-only terhadap HTTPS staging dari PC Windows dengan akun UAT khusus tiga role; tidak submit perubahan data, tidak mengubah branch, aplikasi atau database. Snapshot browser seluruhnya menunjukkan slot blue; SHA server belum dapat dibuktikan lewat SSH (Tailscale). Repo origin/main pada saat audit: a70e0cb. Acuan: 15 mockup adaptasi Stitch M01–M15 yang tersimpan pada docs/assets/mockups, docs/ui-design.md dan Jira. Proyek Stitch langsung dibuka dalam browser tanpa sesi login tetapi kanvas proyek tidak tampil; 10 frame pendukung 16–25 belum tersedia sebagai gambar pembanding, jadi audit tidak menyatakan 1:1 atau semua 25 frame telah dibandingkan.

## Bukti terukur
- 22 route navigasi aktual x 2 viewport (1440x900, 390x844): 44/44 HTTP 200, 0 snapshot document overflow, 0 gambar rusak, 0 modal terbuka otomatis. Tabel masih boleh bergulir mendatar; ini bukan bukti setiap kontrol nyaman di ponsel.
- 3/3 login role, 3/3 guest redirect ke login, 6/6 cross-role dashboard HTTP 403.
- 21 interaksi tambahan: 5 temuan navigasi publik (4 anchor pengganti katalog/kegiatan, 1 mobile nav hilang); 11 form dibuka 200, 3 dashboard dimuat, pencarian M01 tidak cocok/reset, tab M10 berfungsi. Tidak submit CRUD, upload, mutasi data maupun retest ownership record pada staging.
- Dashboard pengelola setelah lazy load menampilkan kapasitas petak dan rencana perawatan terlambat. Dashboard petugas dan warga hanya AccountWidget.
- Empat PR anggota belum merge: #35 Rofii M06, #38 Bitari M09, #32 Arif M12, #36 Wira M15; HAP-67/68 To Do. HAP-77–82 To Do (temuan fungsional audit awal; belum diretest dalam audit visual read-only).
- HAP-74–76 Done bukan HAP-69 Done. CI main a70e0cb telah success pada run 47007934752. PublicHomeTest mengecek judul, teks, keberadaan link, bukan tujuan link; PanelShellTest mengecek logo hadir, font CSS, sidebar/topbar dan satu mobile drawer, bukan kesesuaian gambar logo/screenshot lintas halaman.

## Prioritas temuan terverifikasi
| ID audit | Area | Prioritas | Bukti / usulan penerimaan |
|---|---|---|---|
| UI-01 | Logo | Tinggi | Beranda memakai SVG daun lain; login menampilkan seluruh brand sheet 512x384 dalam 44/40px. Panel crop CSS. Buat aset logo utama dan ikon terpisah, satu komponen bersama dengan rasio asli, alt dan favicon; verifikasi desktop/mobile. Perubahan login/css lokal belum di-commit, jangan ditimpa. |
| UI-02 | Publik | Tinggi | Katalog Pohon/Jelajahi Pohon -> #langkah; Kegiatan/Lihat Kegiatan -> #kegiatan (kartu langkah ketiga). routes/web.php tidak memiliki route katalog/detail publik. Sepakati akses publik dan field aman dengan PM, gunakan data nyata, jangan expose bukti privat atau data adopter. |
| UI-03 | Publik mobile | Tinggi | 390px: 0 link nav header dan 0 tombol menu. Tambahkan navigasi responsif dan keyboard-friendly. |
| UI-04 | Shell lintas role | Sedang | Panel sudah berbagi tema Filament, sidebar/topbar. Header publik berbeda palet/radius. Sidebar mockup vs aktual berbeda grouping, nama, ikon, menu akun; samakan identitas dengan tetap mempertahankan role policy. Jangan tambah tombol dekoratif yang tidak berfungsi. |
| UI-05 | Toolbar/tabel | Sedang | M01 dan banyak modul default 10 per halaman, M02/M03/M11 20; filter inline vs popover vs tanpa filter, aksi text/icon/dropdown, format tanggal dan badge bervariasi. Tetapkan komponen/pola bersama; gunakan 20 sesuai acuan bila acceptance cocok. |
| UI-06 | Dashboard | Tinggi | Pengelola punya widget kapasitas dan rencana terlambat. Petugas/warga hanya kartu akun setelah loading. Butuh dashboard role-specific dengan data real sesuai frame dan akses. |
| UI-07 | Status/bahasa | Sedang | M06 Petugas menampilkan healthy (raw), M04 aktif berupa ikon centang tanpa label di kolom; pastikan label Indonesia/status konsisten dan status tidak hanya berdasarkan ikon/warna. |
| UI-08 | M10/M11 | Sedang | M10 memakai ringkasan dan kartu informasi M11, tidak memiliki 3 kartu ringkasan sesuai frame M10. M11 lebih dekat namun nested table card/filter, ukuran dan posisi header masih beda. Teks verifikasi otoritas perlu dikonfirmasi secara substansi. |
| UI-09 | Aksesibilitas | Sedang | Tidak ada h1 terlihat pada login mobile (h1 berada di panel kiri tersembunyi). Tabel mobile tidak overflow dokumen tetapi kolom memerlukan scroll. Uji fokus/keyboard, kontras, label ikon, target klik, modal, zoom. |
| UI-10 | Integrasi | Tinggi | M06 pengelola/katalog warga belum lengkap, M09/M12/M15 tidak muncul di sidebar dan tidak ada Resource sesuai role di main. Jangan klaim penerimaan hingga merge & regression. |

## Per modul dan pemilik (berdasarkan docs/ui-design.md)
| Modul | Pemilik | Status visual/fungsional audit |
|---|---|---|
| M01 Program | Yoga | Sebagian: judul, search/filter dan tabel ada; pagination 10 vs 20, ikon/format periode/toolbar tidak sama. Aksi sesuai state dan acceptance bukan seluruh tombol mockup. |
| M02 Lokasi | Yoga | Sebagian: search/filter program, badge dan pagination 20 ada. Filter lanjutan tidak tersedia; docs menjelaskan tidak ada acceptance tambahan. |
| M03 Petak | Yoga | Sebagian: ringkasan/widget, kapasitas, reset, filter dan tabel ada; verifikasi loaded widget terpisah dan perbaiki spacing/icon/action visual. |
| M04 Jenis | Rofii | Sebagian: ringkasan mockup tidak tampak, filter status dan status teks perlu penyesuaian; jangan menambah unduh SOP tanpa scope. |
| M05 Kelompok | Rofii | Sebagian: tabel ada, ringkasan/filter petak/toolbar mockup belum sama. |
| M06 Inventaris | Rofii | Terblokir integrasi penuh #35: petugas punya daftar dan form; frame pengelola tidak tersedia di staging, katalog warga/publik belum ada; raw healthy. |
| M07 Kegiatan | Bitari | Sebagian: tabel/status ada; filter status/struktur toolbar, tanggal dan aksi berbeda. |
| M08 Pendaftaran | Bitari | Sebagian: halaman Kehadiran Peserta dan Pendaftaran Saya ada, toolbar/label/kolom berbeda. HAP-81/82 belum ditutup. Jangan tambahkan pendaftaran oleh pengelola bila acceptance tidak memperbolehkan. |
| M09 Penugasan | Bitari | Belum terintegrasi #38; Tugas Saya tidak tersedia. |
| M10 Permohonan | Arif | Sebagian: tab dan form terbuka, 3 summary kartu/CTA/filter/frame berbeda; akun UAT tidak punya permohonan sehingga aksi row tidak diperiksa. |
| M11 Kesepakatan | Arif | Sebagian: header legalitas, tab, 2 summary, 3 kartu informasi ada; row action perlu fixture; HAP-77 belum ditutup. Tolak tidak termasuk acceptance HAP-38. |
| M12 Masalah | Arif | Belum terintegrasi #32. |
| M13 Rencana | Wira | Sebagian: tab status dan tabel/priority ada; pola filter/pagination/aksi berbeda; HAP-78/80 belum ditutup. |
| M14 Realisasi | Wira | Sebagian: tabel dan empty state ada; form petugas terbuka; row actions, upload dan revisi belum dibuktikan; HAP-79 belum ditutup. |
| M15 Pengamatan | Wira | Belum terintegrasi #36. |

## Bukti
- browser-audit.json (44 snapshot dan check login/role/public links)
- interaction-audit.json (21 check)
- compare-m01-m03.jpg, compare-m04-m06.jpg, compare-m07-m09.jpg, compare-m10-m12.jpg, compare-m13-m15.jpg; kiri mockup adaptasi Stitch, kanan staging 1440. Data dan ukuran viewport tidak sama, bukan pixel diff. M06 pembanding petugas (aktor berbeda); M09/M12/M15 tidak tersedia.
- PNG setiap route pada 1440 dan 390, form, dashboard setelah loading, tab M10.
- GitHub main: https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/tree/a70e0cb ; panduan UI: https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/blob/a70e0cb/docs/ui-design.md ; Jira: https://myogaadi1234567.atlassian.net/browse/HAP-69 .

## Gate sebelum HAP-69 Done
1. Integrasikan PR anggota setelah review scope, dependency dan CI; jangan asal merge.
2. Selesaikan HAP-77–82, regresi tiap story; keputusan scope frame vs acceptance didokumentasikan.
3. Rapikan design system bersama: logo, token, shell, komponen, status/label, tabel/pagination, filter, CTA, form/modals, loading/error/empty; implementasikan route publik yang memang disetujui.
4. Dapatkan frame Stitch asli lengkap 25 (termasuk 16–25). Perbandingan desktop dan mobile per frame dengan fixture deterministik. Gambar contoh bukan data produksi.
5. UAT lengkap di DB terisolasi: klik seluruh aksi sesuai role, positive/negative, ownership, validasi, file privat, alur M01–M15, status, audit, pencarian/filter/pagination, logout/keyboard/responsive.
6. Re-run CI dan smoke staging pada SHA terverifikasi, attach bukti, triage dan keputusan PM sebelum menutup HAP-69. Jangan jalankan migrate:fresh atau destructive UAT pada Prisma bersama.
