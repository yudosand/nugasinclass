# Semester (tutup buku) + pembagian Cuanin seragam

Fitur per-semester: data akademik (matkul & progres) dan order kini terikat ke **periode**. Admin bisa **Buka Semester Baru** untuk menutup buku — periode lama diarsipkan (tetap bisa dilihat admin, tidak oleh client), dan **hanya client** (role `client`) direset ke status belum bayar + onboarding ulang supaya daftar & bayar lagi. Admin, marketing, serta pengguna Study Tracker / Simulasi UAS tidak tersentuh. Pengecualian saldo minus khusus Laila dihapus; aturan koreksi pembagian kini seragam (tidak boleh membuat saldo di bawah yang ditahan). Pembagian rata ke semua admin aktif dan komisi referral 10% tidak berubah.

## Deploy — otomatis (push ke `main`)

Rilis ini **menambah migration** (`periods` + kolom `period_id` di `client_courses` & `orders`). Auto-deploy (`ops/deploy.sh`) sudah diperbarui untuk **menjalankan `php artisan migrate --force` di dalam maintenance window** dan membuat **backup DB** (`mysqldump`, best-effort) di samping backup kode sebelum migrate. Jadi:

1. Merge branch ke `main`. GitHub Actions menjalankan seluruh test → build → kirim ke server → maintenance → swap kode → cache → **backup DB + migrate** → health-check → `up`.
2. Migration bersifat **menambah** (tabel + kolom) dan di-backfill ke satu periode awal (nama otomatis mengikuti bulan, mis. "2026/2027 Ganjil"). Tidak ada data yang dihapus. Bisa di-rollback dengan `php artisan migrate:rollback` bila perlu.
3. Untuk migration berisiko di masa depan, ambil snapshot DB (CloudPanel) sebelum merge sebagai pengaman tambahan.

## Cara pakai

- **Buka semester baru:** menu **🗓️ Semester** → isi nama periode → ketik `BUKA SEMESTER BARU` untuk konfirmasi → **Buka Semester Baru**. Semua client direset; mereka daftar & bayar ulang seperti biasa. Input matkul tetap lewat admin seperti sebelumnya (otomatis masuk periode aktif).
- **Lihat semester sebelumnya:** menu Semester → tabel **Riwayat Periode** → klik periode (berlabel *Arsip*) → halaman hanya-baca berisi client, matkul, dan progres sesi 1–8 periode itu.

## Catatan

- Dokumen `UPDATE-MINUS-KHUSUS-LAILA.md` kini **usang** — pengecualian saldo minus tersebut sudah dihapus dari kode pada rilis ini.
- Diuji: suite Laravel/SQLite penuh (165 test) hijau; `bash -n ops/deploy.sh` dan logika blok migrate diverifikasi. `ops/test-deploy.py` berjalan di CI (Ubuntu); di macOS lokal terbatas karena `flock`/symlink `/var`, bukan karena perubahan ini.
