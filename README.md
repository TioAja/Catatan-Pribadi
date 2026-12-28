# CatatanAman (Laravel + SQLite)

Aplikasi web catatan pribadi sederhana dengan kontrol keamanan berlapis, dibangun menggunakan **Laravel** dan **SQLite 3**.

---

## Fitur & Kontrol Keamanan Utama

- **Autentikasi & Password Hashing:** Registrasi dan login berbasis `username` dengan validasi panjang password `8–72` byte, pesan galat login generik, peran registrasi terkunci ke `user`, serta hashing **Bcrypt (`BCRYPT_ROUNDS=12`)** dengan salt unik otomatis.
- **Enkripsi Data Sensitif (`AES-256-GCM`):** Isi catatan (`notes.content_enc`) dienkripsi melalui [NoteEncryptionService](app/Services/NoteEncryptionService.php) menggunakan kunci simetris 256-bit (`NOTE_ENCRYPTION_KEY`) dan **nonce acak 12 byte** baru pada setiap pembuatan maupun pembaruan catatan.
- **Anti-SQL Injection:** Seluruh query database (termasuk pencarian judul di `/search?q=`) memakai Eloquent ORM / Query Builder dengan *parameterized binding*.
- **Anti-XSS & Security Headers:** Seluruh tampilan Blade menggunakan auto-escaping `{{ }}`, serta middleware global [SecurityHeaders](app/Http/Middleware/SecurityHeaders.php) mengirim `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, dan `Content-Security-Policy`.
- **Anti-IDOR & Keamanan Sesi:** Pemeriksaan kepemilikan di server melalui [NotePolicy](app/Policies/NotePolicy.php) pada setiap aksi lihat/ubah/hapus (`403 Forbidden` bagi non-pemilik), `SESSION_DRIVER=database` di SQLite, cookie `HttpOnly` + `SameSite=Lax`, regenerasi ID sesi saat login, serta penghapusan baris sesi di SQLite saat `POST /logout`.
- **Halaman Admin:** Rute `/admin/users` dan `/admin/notes` dilindungi middleware [EnsureUserIsAdmin](app/Http/Middleware/EnsureUserIsAdmin.php).

---

## Prasyarat

- **PHP** `>= 8.2` (diuji pada PHP `8.3.30`) dengan ekstensi aktif: `pdo_sqlite`, `sqlite3`, `openssl`, `mbstring` (dan `zip` untuk instalasi Composer).
- **Composer** `>= 2.x`.

---

## Langkah Instalasi Lokal

1. **Pasang dependensi PHP:**
   ```bash
   composer install
   ```

2. **Siapkan file konfigurasi `.env`:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Buat kunci enkripsi 256-bit (`NOTE_ENCRYPTION_KEY`) dan password seeder lokal di `.env`:**
   ```bash
   php -r "echo 'base64:' . base64_encode(random_bytes(32)) . PHP_EOL;"
   ```
   Salin output tersebut ke `NOTE_ENCRYPTION_KEY=` pada `.env`, lalu isi `SEED_ADMIN_PASSWORD=` dan `SEED_USER_PASSWORD=` dengan password pilihan Anda secara lokal (jangan pernah commit `.env` ke Git).

4. **Siapkan database SQLite dan jalankan migrasi + seeder:**
   ```bash
   touch database/database.sqlite
   php artisan migrate --seed
   ```
   *(Di PowerShell Windows: `New-Item -ItemType File -Path database/database.sqlite -Force`)*

5. **Jalankan server pengembangan lokal:**
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di peramban.

---

## Akun Uji Fiktif (Hasil Seeder)

Password untuk akun berikut diambil dari `SEED_ADMIN_PASSWORD` dan `SEED_USER_PASSWORD` di `.env` lokal dan **tidak** disimpan dalam plaintext di repositori:

| Username | Role | Keterangan |
| --- | --- | --- |
| `admin_demo` | `admin` | Mengakses `/admin/users`, `/admin/notes`, serta mengelola semua catatan |
| `user_a` | `user` | Pengguna reguler pertama (untuk skenario uji IDOR) |
| `user_b` | `user` | Pengguna reguler kedua (memakai password yang sama dengan `user_a` saat seeding untuk memverifikasi salt Bcrypt unik) |

---

## Menjalankan Pengujian Otomatis

Seluruh pengujian unit dan fungsionalitas/keamanan berjalan di SQLite `:memory:`:

```bash
php artisan test
```

---

## Mode Lab Simulasi Sebelum–Sesudah (Opsional, Khusus Lokal)

Untuk keperluan demonstrasi mata kuliah (membandingkan kondisi rentan vs aman pada SQLi, XSS, dan IDOR), aplikasi menyediakan rute `/lab/sqli`, `/lab/xss/{note}`, dan `/lab/idor/{note}` yang **terkunci (`404`) secara default**.

Untuk mengaktifkan sementara hanya di localhost:
1. Pastikan `APP_ENV=local` dan ubah `SECURITY_DEMO_MODE=true` di `.env`.
2. Kembalikan `SECURITY_DEMO_MODE=false` segera setelah demonstrasi selesai.

---

## Dokumentasi Proyek

- [docs/PRD.md](docs/PRD.md) — Product Requirements Document (Laravel + SQLite)
- [AGENTS.md](AGENTS.md) — Panduan AI Agent & aturan keamanan pengembangan
- [docs/PROGRESS.md](docs/PROGRESS.md) — Pelacakan progres seluruh ticket
- `docs/tickets/` — Daftar ticket pengembangan berurutan (`TICKET-01` s.d. `TICKET-14`)
