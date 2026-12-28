# TICKET-07: Fitur Login, Logout Server-Side, & Pesan Galat Generik

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-06` sudah berstatus `Done`, lalu ubah status `TICKET-07` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Mengimplementasikan proses login dan logout aman dengan pesan galat generik, regenerasi sesi saat login, dan penghapusan sesi di database SQLite saat logout.

## Dependensi
- `TICKET-06`

## Detail Tugas
1. **Buat View & Endpoint Login (`GET /login`, `POST /login`):**
   - Buat `resources/views/auth/login.blade.php` berisi form `username`, `password`, dan `@csrf`.
   - Pada `AuthController::login(Request $request)`:
     - Validasi input `username` dan `password` (required, string).
     - Gunakan `Auth::attempt(['username' => ..., 'password' => ...])`.
     - Jika gagal, kembalikan ke halaman login dengan pesan error **generik**, misalnya: `"Username atau password tidak valid."` — **jangan** memberi tahu apakah username ada atau tidak.
     - Jika berhasil, panggil `$request->session()->regenerate()` untuk mencegah Session Fixation, lalu redirect ke `/notes`.
2. **Implementasikan Logout Server-Side (`POST /logout`):**
   - Lindungi dengan middleware `auth`.
   - Panggil `Auth::logout()`, `$request->session()->invalidate()`, dan `$request->session()->regenerateToken()`.
   - Pastikan baris sesi lama di tabel `sessions` SQLite ikut terhapus/tidak dapat dipakai ulang.
   - Redirect ke `/login` dengan pesan informasi logout berhasil.
3. **Verifikasi Alur Sesi:**
   - Pastikan pengguna yang belum login otomatis diarahkan ke `/login` saat mengakses `/notes`.

## File/Komponen Terkait
- `app/Http/Controllers/AuthController.php`
- `resources/views/auth/login.blade.php`
- `routes/web.php`

## Checklist Penyelesaian
- [x] Login berhasil untuk `user` dan `admin` menggunakan `username` dan `password`.
- [x] Login dengan username salah maupun password salah menampilkan pesan galat generik yang identik.
- [x] ID sesi selalu diregenerasi saat login sukses.
- [x] Logout (`POST /logout`) menghapus/menginvalidasi sesi di tabel `sessions` SQLite.
- [x] Cookie sesi lama tidak dapat digunakan kembali setelah logout.
- [x] Status `TICKET-07` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
