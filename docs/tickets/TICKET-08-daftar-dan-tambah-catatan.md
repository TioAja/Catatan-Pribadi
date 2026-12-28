# TICKET-08: Fitur Daftar & Tambah Catatan Pribadi (Enkripsi Otomatis)

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-04` dan `TICKET-07` sudah berstatus `Done`, lalu ubah status `TICKET-08` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Mengimplementasikan halaman daftar catatan (`GET /notes`) dan fitur tambah catatan baru (`GET /notes/new`, `POST /notes/new`) yang otomatis mengenkripsi isi catatan menggunakan `NoteEncryptionService` sebelum disimpan ke SQLite.

## Dependensi
- `TICKET-04`
- `TICKET-07`

## Detail Tugas
1. **Buat `app/Http/Controllers/NoteController.php`:**
   - Inject `NoteEncryptionService` melalui constructor.
   - Method `index()`:
     - Jika `auth()->user()->isAdmin()`, ambil semua catatan beserta relasi `owner` (`Note::with('owner')->latest()->get()`).
     - Jika role `'user'`, ambil hanya catatan milik pengguna saat ini (`Note::where('owner_id', auth()->id())->latest()->get()`).
   - Method `create()`: tampilkan form tambah catatan (`resources/views/notes/create.blade.php`).
   - Method `store(Request $request)`:
     - Validasi `title` (required, string, max 255) dan `content` (required, string).
     - Enkripsi `content` via `$this->encryption->encrypt($validated['content'])`.
     - Simpan catatan dengan `owner_id = auth()->id()`, `title`, dan `content_enc`.
     - Redirect ke `/notes` dengan pesan sukses.
2. **Buat Views Blade:**
   - `resources/views/notes/index.blade.php`: tampilkan daftar judul catatan, pemilik (khusus admin atau info ringkas), tanggal diperbarui, serta tautan ke Detail/Ubah dan tombol Hapus. Tambahkan peringatan singkat agar tidak menulis rahasia di *judul* karena judul dipakai untuk pencarian.
   - `resources/views/notes/create.blade.php`: form `title` dan `content` (textarea teks bebas) dengan `@csrf`.
3. **Daftarkan Rute (`routes/web.php`):**
   - Di bawah middleware `auth`: `GET /notes`, `GET /notes/new`, `POST /notes/new`.

## File/Komponen Terkait
- `app/Http/Controllers/NoteController.php`
- `resources/views/notes/index.blade.php`
- `resources/views/notes/create.blade.php`
- `routes/web.php`

## Checklist Penyelesaian
- [x] Pengguna `user` hanya melihat daftar catatan miliknya di `/notes`.
- [x] Pengguna `admin` melihat seluruh catatan beserta informasi pemiliknya.
- [x] Tambah catatan menyimpan `title` sebagai teks biasa dan `content_enc` dalam kondisi terenkripsi AES-256-GCM di SQLite.
- [x] Seluruh tampilan daftar catatan menggunakan `{{ }}` untuk mencegah XSS.
- [x] Status `TICKET-08` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
