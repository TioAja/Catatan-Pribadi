# TICKET-13: Suite Pengujian Keamanan & Fungsionalitas (`php artisan test`)

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-12` sudah berstatus `Done`, lalu ubah status `TICKET-13` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Menyusun dan menjalankan automated feature tests lengkap menggunakan SQLite (`:memory:` atau test database) untuk memverifikasi seluruh persyaratan fungsional (FR-01 s.d. FR-11) dan kontrol keamanan utama (`T-01` s.d. `T-08` di PRD).

## Dependensi
- `TICKET-12`

## Detail Tugas
1. **Konfigurasi Lingkungan Test (`phpunit.xml`):**
   - Pastikan `phpunit.xml` mengonfigurasi koneksi test ke SQLite (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) dan menyediakan `NOTE_ENCRYPTION_KEY` khusus pengujian.
2. **Buat `tests/Feature/AuthAndSessionTest.php`:**
   - Uji registrasi valid, validasi username/password, dan pencegahan injection `role=admin` saat registrasi.
   - Uji error login generik (username salah vs password salah identik).
   - Uji `user_a` dan `user_b` dengan password sama menghasilkan hash Bcrypt (`$2y$12$`) yang berbeda.
   - Uji atribut cookie sesi (`HttpOnly`, `SameSite=Lax`) dan verifikasi cookie sesi lama ditolak setelah `POST /logout` (baris sesi dihapus dari tabel `sessions`).
3. **Buat `tests/Feature/NoteSecurityTest.php`:**
   - Uji CRUD catatan menyimpan `content_enc` terenkripsi (plaintext tidak ditemukan di kolom DB).
   - Uji IDOR (`T-06`): `user_a` tidak bisa melihat, mengedit, atau menghapus catatan milik `user_b` (`403 Forbidden`), sedangkan `admin_demo` bisa.
   - Uji SQL Injection (`T-04`): pencarian `/search?q=' OR 1=1 --` dan `' UNION SELECT ...` tidak mengembalikan catatan user lain.
   - Uji XSS (`T-05`): judul/isi berisi `<script>alert('XSS')</script>` di-escape (`&lt;script&gt;`) di halaman daftar, detail, search, edit, dan admin notes.
   - Uji akses admin (`T-08`): `user_a` mengakses `/admin/users` dan `/admin/notes` ditolak `403`, sedangkan `admin_demo` berhasil `200`.
   - Uji keberadaan header keamanan (`SecurityHeaders`) pada response.
4. **Jalankan Seluruh Test:**
   - Eksekusi `php artisan test` dan pastikan 100% test lulus tanpa skipped/error.

## File/Komponen Terkait
- `phpunit.xml`
- `tests/Feature/AuthAndSessionTest.php`
- `tests/Feature/NoteSecurityTest.php`

## Checklist Penyelesaian
- [x] `phpunit.xml` menggunakan SQLite untuk pengujian.
- [x] Seluruh skenario `T-01` hingga `T-08` dari `docs/PRD.md` tercakup dalam automated tests.
- [x] `php artisan test` dijalankan dan seluruh unit + feature test lulus 100%.
- [x] Status `TICKET-13` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
