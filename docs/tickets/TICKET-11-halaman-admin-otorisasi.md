# TICKET-11: Halaman Admin & Middleware Otorisasi Peran

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-07` dan `TICKET-09` sudah berstatus `Done`, lalu ubah status `TICKET-11` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Membuat middleware otorisasi peran admin dan membangun halaman khusus admin untuk melihat daftar seluruh pengguna serta mengelola seluruh catatan beserta pemiliknya.

## Dependensi
- `TICKET-07`
- `TICKET-09`

## Detail Tugas
1. **Buat Middleware `app/Http/Middleware/EnsureUserIsAdmin.php`:**
   - Periksa apakah pengguna sudah login dan `$request->user()->isAdmin()`.
   - Jika tidak, kembalikan `abort(403, 'Akses ditolak.')`.
   - Daftarkan alias middleware `admin` di `bootstrap/app.php` (Laravel 11/12).
2. **Buat `app/Http/Controllers/AdminController.php`:**
   - `users()`: mengambil seluruh pengguna beserta jumlah catatannya (`User::withCount('notes')->orderBy('id')->get()`). Pastikan hash password **tidak** pernah dikirim/ditampilkan di view.
   - `notes()`: mengambil seluruh catatan beserta relasi pemilik (`Note::with('owner')->latest()->get()`).
3. **Buat Views Admin:**
   - `resources/views/admin/users.blade.php`: tabel `ID`, `Username`, `Role`, `Jumlah Catatan`, `Tanggal Daftar`.
   - `resources/views/admin/notes.blade.php`: tabel seluruh catatan lengkap dengan nama pemilik (`{{ $note->owner->username }}`), judul, dan tombol Lihat / Ubah / Hapus (yang memanfaatkan fitur `NoteController` + `NotePolicy` admin).
4. **Daftarkan Rute Admin (`routes/web.php`):**
   - Grup route dengan middleware `['auth', 'admin']`:
     - `GET /admin/users` (`admin.users.index`)
     - `GET /admin/notes` (`admin.notes.index`)

## File/Komponen Terkait
- `app/Http/Middleware/EnsureUserIsAdmin.php`
- `bootstrap/app.php`
- `app/Http/Controllers/AdminController.php`
- `resources/views/admin/users.blade.php`
- `resources/views/admin/notes.blade.php`
- `routes/web.php`

## Checklist Penyelesaian
- [x] Middleware `admin` memblokir pengguna ber-role `user` dengan HTTP `403 Forbidden`.
- [x] Halaman `/admin/users` menampilkan daftar semua pengguna tanpa membocorkan kolom `password`.
- [x] Halaman `/admin/notes` menampilkan semua catatan dari semua pengguna beserta nama pemiliknya.
- [x] Seluruh data pengguna dan catatan di halaman admin di-escape dengan `{{ }}` (aman jika ada payload Stored XSS di catatan user).
- [x] Status `TICKET-11` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
