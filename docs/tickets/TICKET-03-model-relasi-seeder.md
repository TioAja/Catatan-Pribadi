# TICKET-03: Model Eloquent, Relasi, & Seeder Akun Uji

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-02` sudah berstatus `Done`, lalu ubah status `TICKET-03` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Mengonfigurasi model `User` dan `Note` beserta relasinya, serta menyiapkan `DatabaseSeeder` untuk membuat akun uji (`admin_demo`, `user_a`, `user_b`) tanpa menyimpan password plaintext di repositori.

## Dependensi
- `TICKET-02`

## Detail Tugas
1. **Konfigurasi Model `User` (`app/Models/User.php`):**
   - `$fillable`: `['username', 'password']` (jangan masukkan `role` ke `$fillable` agar aman dari mass-assignment saat registrasi publik; tetapkan `role` secara eksplisit saat seeding).
   - `$hidden`: `['password', 'remember_token']`.
   - Helper method `isAdmin(): bool` yang mengembalikan `$this->role === 'admin'`.
   - Relasi `notes()` (`hasMany(Note::class, 'owner_id')`).
2. **Buat Model `Note` (`app/Models/Note.php`):**
   - `$fillable`: `['owner_id', 'title', 'content_enc']` (atau `['title', 'content_enc']` dengan `owner_id` diisi lewat relasi `$user->notes()->create(...)`).
   - Relasi `owner()` (`belongsTo(User::class, 'owner_id')`).
3. **Buat `DatabaseSeeder` (`database/seeders/DatabaseSeeder.php`):**
   - Ambil password seed dari environment variable (mis. `SEED_ADMIN_PASSWORD` dan `SEED_USER_PASSWORD` di `.env` dengan fallback aman hanya di local/testing atau melempar instruksi jelas jika kosong — **jangan** menuliskan password tetap di PRD/README).
   - Buat 3 akun uji fiktif:
     - `admin_demo` dengan role `'admin'`
     - `user_a` dengan role `'user'`
     - `user_b` dengan role `'user'` dan **password yang sama dengan `user_a`** agar hash Bcrypt keduanya dapat dibandingkan (membuktikan salt acak unik).
   - Catatan: Seeder untuk catatan contoh bisa dibuat di sini (atau ditambahkan/diperbarui di `TICKET-04` setelah `NoteEncryptionService` selesai agar catatan uji langsung terenkripsi AES-256-GCM).
4. **Verifikasi Seeder:**
   - Jalankan `php artisan db:seed` (atau `migrate:fresh --seed`) dan pastikan `user_a` dan `user_b` memiliki prefix `$2y$12$` serta hash berbeda.

## File/Komponen Terkait
- `app/Models/User.php`
- `app/Models/Note.php`
- `database/seeders/DatabaseSeeder.php`
- `.env.example` (tambahkan placeholder `SEED_ADMIN_PASSWORD=` dan `SEED_USER_PASSWORD=`)

## Checklist Penyelesaian
- [x] Model `User` memiliki relasi `notes()`, method `isAdmin()`, dan `role` tidak berada di `$fillable`.
- [x] Model `Note` memiliki relasi `owner()`.
- [x] `DatabaseSeeder` membuat `admin_demo`, `user_a`, dan `user_b` secara idempoten (`firstOrCreate` / `updateOrCreate`).
- [x] `user_a` dan `user_b` memakai password yang sama saat seeding namun menghasilkan hash Bcrypt (`$2y$12$`) yang berbeda di SQLite.
- [x] Tidak ada password asli yang di-hardcode di kode/dokumentasi atau ter-commit ke Git.
- [x] Status `TICKET-03` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
