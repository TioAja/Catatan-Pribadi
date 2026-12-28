# TICKET-06: Fitur Registrasi Pengguna & Validasi Bcrypt Cost 12

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-03` dan `TICKET-05` sudah berstatus `Done`, lalu ubah status `TICKET-06` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Mengimplementasikan fitur registrasi pengguna (`GET /register` dan `POST /register`) dengan validasi ketat, hashing Bcrypt cost 12, dan penguncian peran bawaan ke `user`.

## Dependensi
- `TICKET-03`
- `TICKET-05`

## Detail Tugas
1. **Buat Controller & View Registrasi:**
   - Tambahkan method `showRegister()` dan `register(Request $request)` pada `app/Http/Controllers/AuthController.php`.
   - Buat view `resources/views/auth/register.blade.php` (memperluas `layouts.app`) dengan form `username`, `password`, dan `password_confirmation` serta `@csrf`.
2. **Aturan Validasi (FR-01):**
   - `username`: wajib, string, minimal 3 karakter, maksimal 32 karakter, hanya huruf/angka/underscore (`regex:/^[a-zA-Z0-9_]+$/`), unik di tabel `users`.
   - `password`: wajib, string, minimal 8 karakter, maksimal 72 karakter (batas Bcrypt), dan terkonfirmasi (`confirmed`).
3. **Keamanan Role & Hashing:**
   - Hash password menggunakan `Hash::make($validated['password'])` (dengan `BCRYPT_ROUNDS=12`).
   - Pastikan saat pembuatan user baru, `$user->role = 'user'` ditetapkan secara eksplisit di server dan **abaikan** jika ada field `role` pada request payload.
   - Setelah registrasi berhasil, arahkan ke `/login` dengan pesan sukses (atau login otomatis jika diinginkan — utamakan redirect ke `/login` agar alur uji login terpisah jelas).
4. **Daftarkan Rute:**
   - `GET /register` dan `POST /register` dilindungi middleware `guest`.

## File/Komponen Terkait
- `app/Http/Controllers/AuthController.php`
- `resources/views/auth/register.blade.php`
- `routes/web.php`

## Checklist Penyelesaian
- [x] Halaman `/register` tampil rapi dan hanya dapat diakses oleh `guest`.
- [x] Validasi username (3–32 char, `^[a-zA-Z0-9_]+$`, unique) dan password (8–72 char, confirmed) berjalan baik.
- [x] Password tersimpan sebagai hash Bcrypt (`$2y$12$...`) di tabel `users` SQLite.
- [x] Pengiriman parameter `role=admin` dari form tidak mengubah role user (tetap `'user'`).
- [x] Status `TICKET-06` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
