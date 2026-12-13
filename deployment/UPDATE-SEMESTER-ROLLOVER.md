# Semester (tutup buku) + pembagian Cuanin seragam

Fitur per-semester. Admin **Buka Semester Baru** untuk menutup buku: periode lama diarsipkan (sebagai catatan tanggal) dan **semua akun client (role `client`) DIHAPUS** beserta data akademiknya (matkul & progres), sehingga tiap semester mereka **mendaftar ulang dari awal seperti client baru** (nomor HP jadi bebas lagi). **Riwayat keuangan/Cuanin tetap tersimpan** (settlement, entries, konversi referral tidak ikut terhapus — sesuai desain hapus-client yang sudah ada). Admin, marketing, serta pengguna Study Tracker / Simulasi UAS tidak tersentuh. Ada juga aksi **"Hapus semua akun client"** (tanpa buka periode) untuk membersihkan sisa client. Kedua aksi butuh konfirmasi ketik `HAPUS SEMUA CLIENT` dan bersifat **permanen**. Pengecualian saldo minus khusus Laila dihapus; aturan koreksi pembagian kini seragam (tidak boleh membuat saldo di bawah yang ditahan). Pembagian rata ke semua admin aktif dan komisi referral 10% tidak berubah.

## Deploy — otomatis (push ke `main`)

Rilis ini **menambah migration** (`periods` + kolom `period_id` di `client_courses` & `orders`). Auto-deploy (`ops/deploy.sh`) sudah diperbarui untuk **menjalankan `php artisan migrate --force` di dalam maintenance window** dan membuat **backup DB** (`mysqldump`, best-effort) di samping backup kode sebelum migrate. Jadi:

1. Merge branch ke `main`. GitHub Actions menjalankan seluruh test → build → kirim ke server → maintenance → swap kode → cache → **backup DB + migrate** → health-check → `up`.
2. Migration bersifat **menambah** (tabel + kolom) dan di-backfill ke satu periode awal (nama otomatis mengikuti bulan, mis. "2026/2027 Ganjil"). Tidak ada data yang dihapus. Bisa di-rollback dengan `php artisan migrate:rollback` bila perlu.
3. Untuk migration berisiko di masa depan, ambil snapshot DB (CloudPanel) sebelum merge sebagai pengaman tambahan.

## Akses

Menu **Semester** dan kedua aksinya (buka semester / hapus client) **hanya bisa diakses oleh owner** = admin tertua (akun admin dengan id terkecil). Admin lain tidak melihat menunya dan mendapat 403 bila mencoba mengaksesnya langsung. Tidak perlu kolom/migration baru — owner ditentukan dinamis.

## Cara pakai

- **Buka semester baru:** menu **🗓️ Semester** → isi nama periode → ketik `BUKA SEMESTER BARU` untuk konfirmasi → **Buka Semester Baru**. Semua client direset; mereka daftar & bayar ulang seperti biasa. Input matkul tetap lewat admin seperti sebelumnya (otomatis masuk periode aktif).
- **Riwayat Periode:** menu Semester → tabel Riwayat Periode mencatat kapan tiap semester dibuka/ditutup (audit). Data akademik semester lama tidak disimpan karena client dihapus saat tutup buku; yang tersisa hanyalah riwayat keuangan/Cuanin.

## Catatan

- Dokumen `UPDATE-MINUS-KHUSUS-LAILA.md` kini **usang** — pengecualian saldo minus tersebut sudah dihapus dari kode pada rilis ini.
- Diuji: suite Laravel/SQLite penuh (165 test) hijau; `bash -n ops/deploy.sh` dan logika blok migrate diverifikasi. `ops/test-deploy.py` berjalan di CI (Ubuntu); di macOS lokal terbatas karena `flock`/symlink `/var`, bukan karena perubahan ini.
