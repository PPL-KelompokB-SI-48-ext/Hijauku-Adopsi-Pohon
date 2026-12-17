# Panduan melanjutkan pekerjaan Rofii di M04

Catatan ini diperbarui berdasarkan pemeriksaan GitHub dan Jira pada 11 November 2026. PR #12 dari branch personal `Rofii` sudah ditutup tanpa merge. Nama branch tersebut diterima PM; pertahankan branch dan commit uniknya.

## Kondisi saat audit

- HAP-16/HJK-010, HAP-17/HJK-011, dan HAP-18/HJK-012 berstatus In Progress.
- PR #12 ditutup tanpa merge. Pada saat audit, branch memiliki 5 commit yang belum ada di `main` dan tertinggal 16 commit.
- Diff PR lama memperlihatkan sebagian pekerjaan HAP-16 dan pemilihan jenis pohon untuk HAP-17. HAP-18 tidak tampak di dalam PR. Periksa ulang seluruh perubahan di branch sebelum menentukan story yang siap.
- CI terakhir pada PR lama berjalan di head lama dan tidak memeriksa integrasi dengan `main` saat ini.
- Jira masih punya due date HAP-16 tanggal 1 November dan HAP-17 tanggal 8 November. Karena tanggal sudah lewat, pemilik perlu memberi rencana baru yang realistis di Jira.

## Langkah yang perlu dilakukan

1. Pastikan semua perubahan lokal sudah commit atau disimpan. Jangan menghapus atau mengganti nama branch.
2. Sinkronkan branch personal dengan `main`:

   ```powershell
   git fetch origin
   git switch Rofii
   git status --short
   git merge origin/main
   ```

3. Selesaikan konflik pada branch `Rofii`. Periksa perubahan dari kedua sisi, khususnya Policy, `AppServiceProvider`, migration, dan Resource. Jangan gunakan `git push --force`.
4. Tinjau diff lama terhadap acceptance HAP-16, HAP-17, dan HAP-18. Pastikan tiap issue memang tercakup dan lengkap; jangan menyatakan Done untuk bagian yang belum selesai atau belum diuji.
5. Pastikan pengujian mencakup izin manager saat membuat jenis pohon, validasi nama, audit log, serta pemilihan jenis yang sesuai oleh petugas. Tambahkan tes Dusk untuk alur M04 yang melalui browser. Jalankan tes dengan database SQLite yang terisolasi, bukan database pribadi atau MySQL bersama.
6. Jalankan pemeriksaan, lalu push ke branch personal:

   ```powershell
   php artisan test --testsuite=Unit
   php artisan test --testsuite=Feature
   php artisan dusk
   npm run build
   git push origin Rofii
   ```

7. Pastikan setiap story yang akan diberi status Done sudah memenuhi acceptance dan tes relevan di branch `Rofii` yang di-push, CI terbaru lulus, dan review serta penerimaan PM selesai. Periksa panel Development Jira dan perbarui status hanya untuk story yang benar-benar memenuhi semua syarat.
8. Perbarui due date story yang terlambat bersama PM. Original estimate adalah rencana; catat work log hanya untuk waktu yang benar-benar dipakai. Jangan mengarang actual time.

Setelah story M04 siap dan jadwal integrasi Sprint 1 dimulai, buka PR pengganti dari branch personal `Rofii` ke `main`. Sertakan issue yang benar-benar tercakup, acceptance yang dipenuhi, dan hasil tes. Sinkronkan `origin/main`, selesaikan konflik sendiri, minta review Yoga, dan tunggu CI terbaru. PR #12 sudah ditutup, jadi PR baru hanya dibuka setelah perubahan lengkap dan siap ditinjau. Pertahankan branch `Rofii` setelah merge. Panduan umum ada di [CONTRIBUTING.md](../CONTRIBUTING.md) dan [alur Jira](jira-workflow.md).
