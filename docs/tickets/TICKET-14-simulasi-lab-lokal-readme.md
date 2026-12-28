# TICKET-14: Mode Simulasi Uji Sebelum-Sesudah (Local Lab) & Finalisasi README

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-13` sudah berstatus `Done`, lalu ubah status `TICKET-14` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Menyediakan lab simulasi perbandingan sebelum–sesudah (rentan vs aman untuk SQLi, XSS, dan IDOR) yang terkunci aman hanya untuk lingkungan lokal (`APP_ENV=local` & `SECURITY_DEMO_MODE=true`), melengkapi `README.md`, dan melakukan audit keamanan akhir repositori.

## Dependensi
- `TICKET-13`

## Detail Tugas
1. **Lab Simulasi Terisolasi (Opsional/Terkontrol untuk Demo Tugas):**
   - Tambahkan flag `.env` dan `.env.example`: `SECURITY_DEMO_MODE=false` (default wajib `false`).
   - Buat `app/Http/Controllers/SecurityLabController.php` dan rute di bawah prefix `/lab` yang **hanya terdaftar/aktif jika `app()->environment('local') && config('catatan.security_demo_mode') === true`** (jika tidak, kembalikan `404`).
   - Sediakan 3 simulasi pembanding berlabel peringatan merah jelas (*"SIMULASI RENTAN - KHUSUS DEMO LOKAL"*):
     - `/lab/sqli?q=`: contoh query string concatenation pada SQLite untuk mendemonstrasikan `' OR 1=1 --` sebelum perbaikan di `/search`.
     - `/lab/xss/{note}`: contoh rendering tanpa escaping (`{!! !!}`) sebelum perbaikan di `/notes/{note}`.
     - `/lab/idor/{note}`: contoh endpoint detail tanpa cek `NotePolicy` sebelum perbaikan di `/notes/{note}`.
   - Buat feature test yang memastikan route `/lab/*` mengembalikan `404` ketika `SECURITY_DEMO_MODE=false` atau bukan environment `local`.
2. **Buat/Perbarui `README.md` di Direktori Utama:**
   - Ringkasan aplikasi **CatatanAman** (Laravel + SQLite).
   - Prasyarat (PHP 8.2/8.3+, Composer, ekstensi `pdo_sqlite` & `openssl`).
   - Langkah instalasi lokal (`composer install`, salin `.env.example` ke `.env`, `php artisan key:generate`, generate `NOTE_ENCRYPTION_KEY`, buat `database/database.sqlite`, `php artisan migrate --seed`, `php artisan serve`).
   - Daftar akun uji fiktif (`admin_demo`, `user_a`, `user_b`) tanpa mencantumkan password plaintext.
   - Cara menjalankan automated test (`php artisan test`) dan cara mengaktifkan/menonaktifkan mode lab demo lokal.
3. **Audit Akhir Repositori:**
   - Pastikan tidak ada `{!! !!}` di `resources/views/auth/`, `notes/`, `admin/`, `layouts/`.
   - Pastikan tidak ada raw SQL concatenation di `app/Http/Controllers/` (kecuali di `SecurityLabController` yang terkunci oleh guard `local` + `SECURITY_DEMO_MODE`).
   - Pastikan `git status` tidak melacak `.env` maupun `database/database.sqlite`.
   - Jalankan `php artisan test` untuk konfirmasi akhir.

## File/Komponen Terkait
- `config/catatan.php`, `.env.example`
- `app/Http/Controllers/SecurityLabController.php`
- `resources/views/lab/`
- `tests/Feature/SecurityLabGuardTest.php`
- `README.md`

## Checklist Penyelesaian
- [x] Mode simulasi `/lab/*` hanya dapat diakses ketika `APP_ENV=local` dan `SECURITY_DEMO_MODE=true` (selain itu `404`).
- [x] `SecurityLabGuardTest` memverifikasi `/lab/*` terkunci saat mode nonaktif.
- [x] `README.md` lengkap, akurat, dan tidak mencantumkan rahasia/password plaintext.
- [x] Audit `.gitignore` dan seluruh `php artisan test` lulus 100%.
- [x] Status `TICKET-14` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
