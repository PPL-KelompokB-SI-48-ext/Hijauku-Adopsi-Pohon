# HAP-83 — Verifikasi penerimaan dan penutupan, 3 Desember 2026

## Baseline
- GitHub main: 758b70bfaf1360c601a092cd7c836a071ca56ac2, PR #47 (implementasi 13cadc1).
- Tree commit worktree 13cadc1 identik dengan tree merge 758b70b.
- CI main 47051085578 sukses: 11 Unit (11 assertion), 321 Feature (1465 assertion), 19 Dusk (155 assertion). Migrasi/seeder SQLite, MySQL, PostgreSQL, validasi route, Vite lulus.
- Publish 47051456887 sukses, gate rollback/migrasi atomik lulus, 112/112 probe tanpa error.
- Staging HTTPS slot green: halaman memakai logo/favicon/tema/CTA HAP-83. SSH Tailscale tidak tersedia; SSH LAN menunjukkan perubahan host key, sehingga tidak diterobos. SHA container aktif belum dikonfirmasi langsung.

## Acceptance M01–M03
HAP-7–15 tetap Done; HAP-74 (alur sampai arsip), HAP-75 (CI Dusk), HAP-76 (staging) tetap Done.
- M01: ProgramCreationTest dan ProgramStatusWorkflowTest mencakup validasi, aktor, aktivasi, penyelesaian dan arsip serta transisi ditolak. Browser staging memeriksa daftar/form, pencarian, reset, filter status Draf sampai daftar kembali, pagination 20/50. Edit/hapus program bukan scope; tidak menambah aksi yang melanggar acceptance.
- M02: SiteManagementTest dan SiteCreationTest mencakup validasi lokasi, induk, koreksi dengan alasan, relasi, penghapusan aman, filter dan modal edit. Browser staging memeriksa daftar/form, pencarian/filter/reset, pagination, modal Lihat tanpa field editable.
- M03: PlotCreationTest, PlotCapacityTest, PlotClosureTest mencakup kode/kapasitas, ambang 90%, penolakan overcapacity, alasan penutupan, histori dan larangan petak tertutup pada form penanaman. Browser staging memeriksa daftar/form, pencarian/filter/reset, pagination, modal Lihat tanpa field editable. Widget kapasitas dibuktikan oleh Dusk dengan wait hingga data tampil; snapshot awal dapat menangkap placeholder lazy-loading.

## Bukti browser staging
- staging-closure.json: 46 pemeriksaan awal, 43 lulus, 3 kegagalan selector pagination (bukan bug aplikasi).
- pagination-modal-retest.json dan staging-controls-final.json: pemeriksaan tambahan awal, beberapa selector/wait/filter searchable belum tepat; pagination 3/3 lulus dan modal Lihat sites/plots lulus setelah locator diperbaiki.
- staging-filter-timing.json: 3/3 lulus, termasuk M01 filter Draf dan reset setelah respons Livewire selesai.
- staging-relational-filters.json: 7/7 lulus, termasuk filter relasi dan reset M02/M03, pagination 20/50, kedua modal Lihat, logout.
- Setelah menggabungkan retest yang menggantikan kegagalan skrip, 46/46 pemeriksaan awal dan 6 pemeriksaan tambahan unik lulus (52/52). Tidak ada klaim bahwa run pertama bebas kegagalan.
- 22 screenshot dari 11 route (1440 dan 390 px), HTTP 200, logo termuat, Inter termuat, 0 overflow dokumen dan 0 gambar gagal. Guest redirect 3/3, login 3/3, akses silang 403 6/6.
- Katalog/detail publik menunggu M06 dan keputusan field aman HAP-84; CTA saat ini berlabel benar. Frame Stitch pendukung 16–25 belum diverifikasi langsung. Ini penerimaan HAP-83 dengan scope tercatat, bukan penerimaan keseluruhan HAP-69.
- Uji browser staging tidak mengubah record bisnis; pengujian mutasi dilakukan di database uji melalui CI. Percobaan server uji Windows tambahan timeout pada autoload PHP, tidak digunakan sebagai bukti lulus; CI pada tree yang sama sukses.

## Keputusan
HAP-83 memenuhi acceptance yang disepakati: logo/favicon bersama, token/font, shell publik/panel, mobile navigation, CTA berfungsi sesuai role, pagination, pencarian/filter/reset dan aksi sesuai M01–M03, bukti Feature/Dusk serta screenshot. Tidak ditemukan bug baru pada pemeriksaan tersebut dan tidak perlu PR duplikat. HAP-83 dapat Done. HAP-67/68 menunggu PR #35/#38/#32/#36 (Changes Requested); HAP-69 tetap In Progress dan HAP-73 tetap To Do sampai seluruh prasyarat dipenuhi. Tidak mengubah branch anggota atau database bersama.

Referensi:
- https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/pull/47
- https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/47051085578
- https://github.com/PPL-KelompokB-SI-48-ext/Hijauku-Adopsi-Pohon/actions/runs/47051456887
- https://myogaadi1234567.atlassian.net/browse/HAP-83
