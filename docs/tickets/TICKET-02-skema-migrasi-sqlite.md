# TICKET-02: Skema Database & Migrasi SQLite

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-01` sudah berstatus `Done`, lalu ubah status `TICKET-02` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Membangun migrasi database SQLite untuk tabel `users`, `notes`, dan `sessions` sesuai spesifikasi model data di `docs/PRD.md`.

## Dependensi
- `TICKET-01`

## Detail Tugas
1. **Sesuaikan Migrasi `users`:**
   - Gunakan `username` (string 32, unique) menggantikan/selain kebutuhan dasar Laravel (tidak wajib memerlukan email karena PRD menggunakan `username`, atau sesuaikan migrasi bawaan Laravel agar bersih dengan kolom: `id`, `username` unique, `password`, `role` default `'user'`, `timestamps`).
   - Tambahkan constraint atau validasi tingkat skema/aplikasi bahwa `role` hanya bernilai `'admin'` atau `'user'`.
2. **Buat Migrasi Tabel `notes`:**
   - Kolom:
     - `id` (primary key auto-increment)
     - `owner_id` (`foreignId('owner_id')->constrained('users')->cascadeOnDelete()`, terindeks)
     - `title` (`string('title')`, terindeks untuk pencarian)
     - `content_enc` (`binary('content_enc')` atau `text('content_enc')` — tidak null, menyimpan ciphertext AES-256-GCM + nonce + tag)
     - `timestamps` (`created_at`, `updated_at`)
3. **Verifikasi Tabel `sessions`:**
   - Pastikan migrasi tabel `sessions` (bawaan Laravel untuk `SESSION_DRIVER=database`) tersedia dan ikut termigrasi di SQLite.
4. **Jalankan Migrasi:**
   - Jalankan `php artisan migrate:fresh` dan verifikasi struktur tabel di `database/database.sqlite`.

## File/Komponen Terkait
- `database/migrations/*_create_users_table.php`
- `database/migrations/*_create_notes_table.php`
- `database/migrations/*_create_sessions_table.php` (jika terpisah)

## Checklist Penyelesaian
- [x] Migrasi `users` memiliki kolom `id`, `username` (unique), `password`, `role` (default `'user'`), dan timestamps.
- [x] Migrasi `notes` memiliki `id`, `owner_id` (FK ke `users.id` dengan `ON DELETE CASCADE`), `title` (indexed), `content_enc`, dan timestamps.
- [x] Tabel `sessions` tersedia di SQLite untuk penyimpanan sesi sisi server.
- [x] `php artisan migrate:fresh` berhasil tanpa error pada SQLite.
- [x] Status `TICKET-02` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
