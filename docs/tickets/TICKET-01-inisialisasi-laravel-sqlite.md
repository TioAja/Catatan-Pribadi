# TICKET-01: Inisialisasi Proyek Laravel & Konfigurasi SQLite

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Ubah status `TICKET-01` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Menginisialisasi proyek Laravel di direktori utama project (`c:\Sistem Keamanan`) dengan database **SQLite** sebagai database utama, tanpa menghapus atau menimpa `AGENTS.md`, `docs/`, dan `PRD_230170056_Riski_Agustio.md`.

## Dependensi
- Tidak ada (Ticket pertama).

## Detail Tugas
1. **Inisialisasi Laravel:**
   - Karena direktori utama sudah berisi `AGENTS.md`, `docs/`, dan `PRD_230170056_Riski_Agustio.md`, buat proyek Laravel baru di folder sementara (misalnya `_laravel_tmp` dengan `composer create-project laravel/laravel _laravel_tmp`) lalu pindahkan seluruh isinya ke direktori utama tanpa menimpa `AGENTS.md`, `docs/`, dan PRD lama, lalu hapus folder sementara.
2. **Konfigurasi SQLite:**
   - Buat file kosong `database/database.sqlite` jika belum ada.
   - Atur `.env` dan `.env.example`:
     - `DB_CONNECTION=sqlite`
     - `DB_DATABASE=database/database.sqlite` (atau path absolut sesuai standar Laravel SQLite)
     - `DB_FOREIGN_KEYS=true`
     - `BCRYPT_ROUNDS=12`
     - `SESSION_DRIVER=database`
     - Tambahkan placeholder `NOTE_ENCRYPTION_KEY=` pada `.env.example`, dan generate kunci 32-byte (hex atau base64) untuk `.env` lokal.
   - Verifikasi `config/database.php` pada koneksi `sqlite` mengaktifkan `foreign_key_constraints => env('DB_FOREIGN_KEYS', true)`.
3. **Inisialisasi Git & `.gitignore`:**
   - Pastikan Git diinisialisasi (`git init` jika belum ada).
   - Pastikan `.gitignore` mengecualikan: `.env`, `database/*.sqlite`, `database/*.sqlite-journal`, `/vendor`, `node_modules/`, file kunci `*.pem`, `*.key`, dan log.
4. **Verifikasi Awal:**
   - Jalankan `php artisan --version` dan `php artisan about` atau cek koneksi SQLite (`php artisan migrate:status`).

## File/Komponen Terkait
- `.env`, `.env.example`, `.gitignore`
- `config/database.php`
- `database/database.sqlite`

## Checklist Penyelesaian
- [x] Proyek Laravel terpasang bersih di direktori utama tanpa menghapus `AGENTS.md` dan `docs/`.
- [x] Database terkonfigurasi ke SQLite (`database/database.sqlite`) dengan `foreign_key_constraints` aktif.
- [x] `BCRYPT_ROUNDS=12` dan `SESSION_DRIVER=database` terkonfigurasi di `.env` dan `.env.example`.
- [x] `NOTE_ENCRYPTION_KEY` tersedia di `.env` (dan placeholder di `.env.example`).
- [x] `.gitignore` mengecualikan `.env` dan file database SQLite.
- [x] `php artisan --version` berjalan tanpa error.
- [x] Status `TICKET-01` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
