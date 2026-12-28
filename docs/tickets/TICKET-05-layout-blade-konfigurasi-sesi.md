# TICKET-05: Layout Blade Dasar & Konfigurasi Keamanan Sesi/Cookie

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-01` sudah berstatus `Done`, lalu ubah status `TICKET-05` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Menyiapkan tampilan dasar aplikasi web (layout Blade minimal dan fungsional) serta memastikan konfigurasi cookie dan sesi Laravel menerapkan prinsip keamanan (`HttpOnly`, `SameSite=Lax`, lifetime terbatas, opsi `Secure`).

## Dependensi
- `TICKET-01`

## Detail Tugas
1. **Konfigurasi Keamanan Sesi (`config/session.php` & `.env`):**
   - Pastikan `'driver' => env('SESSION_DRIVER', 'database')`.
   - Pastikan `'http_only' => true`.
   - Pastikan `'same_site' => 'lax'`.
   - Pastikan `'secure' => env('SESSION_SECURE_COOKIE', false)` (diatur `false` saat development lokal HTTP dan siap `true` untuk HTTPS).
   - Atur `'lifetime' => env('SESSION_LIFETIME', 30)` (30 menit sesuai kebutuhan keamanan sesi pada PRD).
2. **Buat Layout Utama (`resources/views/layouts/app.blade.php`):**
   - HTML5 standar dengan CSS internal/minimal di `public/css/app.css` (tanpa CDN eksternal agar selaras dengan CSP `default-src 'self'`).
   - Header navigasi dinamis:
     - Guest: tautan ke Login dan Registrasi.
     - Auth: nama pengguna (`{{ auth()->user()->username }}`), tautan ke Catatan Saya (`/notes`), Tambah Catatan (`/notes/new`), form Pencarian (`/search`), tautan Halaman Admin (`/admin/users` dan `/admin/notes`) khusus jika `auth()->user()->isAdmin()`, serta tombol Logout (`<form method="POST" action="{{ route('logout') }}">` dengan `@csrf`).
   - Area tampilan flash message (`success`, `error`, dan validation errors) menggunakan auto-escaping `{{ }}`.
3. **Konfigurasi Route Awal (`routes/web.php`):**
   - Route `/` mengarahkan pengguna yang sudah login ke `/notes`, atau tamu ke `/login`.

## File/Komponen Terkait
- `config/session.php`
- `.env`, `.env.example`
- `public/css/app.css`
- `resources/views/layouts/app.blade.php`
- `routes/web.php`

## Checklist Penyelesaian
- [x] `config/session.php` menggunakan `http_only => true`, `same_site => 'lax'`, `lifetime => 30`, dan driver `database`.
- [x] Layout `layouts/app.blade.php` berfungsi tanpa asset eksternal (mendukung CSP `self`).
- [x] Tombol logout di layout menggunakan metode `POST` dengan `@csrf`.
- [x] Seluruh tampilan pesan di layout memakai sintaks Blade `{{ }}` (aman dari XSS).
- [x] Status `TICKET-05` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
