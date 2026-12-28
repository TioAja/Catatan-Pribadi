# Product Requirements Document (PRD)

## CatatanAman: Aplikasi Web Catatan Pribadi Aman (Laravel + SQLite)

| Item | Keterangan |
| --- | --- |
| **Nama Project** | CatatanAman |
| **Mata Kuliah** | Keamanan Sistem Komputer, S1 Teknik Informatika |
| **Penulis** | Riski Agustio |
| **NIM** | 230170056 |
| **Tema (digit NIM terakhir = 6)** | Catatan pribadi |
| **Framework & Bahasa** | **Laravel (PHP 8.2/8.3+)**, Blade Templates |
| **Basis Data** | **SQLite 3** (`database/database.sqlite`) |
| **Versi Dokumen** | 2.0 (Disesuaikan ke Laravel + SQLite, Fokus Aplikasi Web) |
| **Tanggal Pembaruan** | 7 Desember 2026 |

---

## 1. Ringkasan

**CatatanAman** adalah aplikasi web untuk menyimpan catatan pribadi dengan fokus pada penerapan kontrol keamanan aplikasi web. Pengguna dapat mendaftar, login, lalu menambah, melihat, mengubah, menghapus, dan mencari catatan miliknya. Admin dapat melihat dan mengelola semua catatan serta daftar pengguna.

Dokumen ini merupakan pembaruan dari PRD awal ([PRD_230170056_Riski_Agustio.md](../PRD_230170056_Riski_Agustio.md)) dengan penyesuaian penuh ke **ekosistem Laravel dan database SQLite**, serta memfokuskan lingkup **hanya pada pengembangan dan keamanan aplikasi web** (seluruh pekerjaan infrastruktur/server Linux seperti Ubuntu VM, SSH, `ufw`, Nginx, systemd, dan `cron` dikeluarkan dari lingkup pengembangan).

---

## 2. Tujuan dan Non-Tujuan

### 2.1 Tujuan
- Membangun aplikasi web **CatatanAman** berbasis **Laravel + SQLite** yang memenuhi seluruh kebutuhan fungsional tema *Catatan Pribadi* (registrasi/login, dua peran, CRUD catatan, pencarian, dan kolom teks bebas).
- Menerapkan kontrol keamanan aplikasi web secara berlapis (*defense in depth*):
  1. Hashing password dengan **Bcrypt + Salt unik** (cost 12).
  2. Enkripsi isi catatan sensitif dengan **AES-256-GCM** (nonce 12-byte unik per enkripsi).
  3. Proteksi **SQL Injection** (Query Builder / Eloquent parameterized queries).
  4. Proteksi **Cross-Site Scripting (XSS)** (Blade auto-escaping dan header CSP).
  5. Proteksi **IDOR (Insecure Direct Object Reference)** melalui otorisasi berbasis Laravel Policy pada setiap akses data.
  6. **Keamanan Sesi & Cookie** (server-side database session di SQLite, invalidasi saat logout, flag `HttpOnly`, `SameSite=Lax`, serta `Secure` saat HTTPS).
  7. **CSRF Protection & Security Headers** di level aplikasi Laravel.
- Menyediakan suite pengujian otomatis (`php artisan test`) dan skenario pembuktian sebelum–sesudah (untuk SQLi, XSS, dan IDOR pada mode demo lokal terkontrol).

### 2.2 Non-Tujuan (Di Luar Lingkup)
- Seluruh konfigurasi dan administrasi **server Linux** (instalasi/hardening Ubuntu, konfigurasi SSH, firewall `ufw`, pemindaian `nmap`/`Lynis`, Nginx reverse proxy, sertifikat TLS OpenSSL di OS, unit `systemd`, serta skrip `cron`/`backup.sh` Linux).
- Desain UI kompleks atau penggunaan SPA/framework frontend besar (cukup Blade Templates dengan CSS minimal, bersih, dan fungsional).
- Fitur di luar kebutuhan inti seperti berbagi catatan antar pengguna, lampiran file besar, notifikasi email, atau reset password via email.

---

## 3. Pengguna, Peran, dan Akun Uji

### 3.1 Peran Pengguna
| Peran | Kode Role | Hak Akses |
| --- | --- | --- |
| **Pengguna Biasa** | `user` | Registrasi mandiri. Hanya dapat melihat, menambah, mengubah, menghapus, dan mencari catatan miliknya sendiri. |
| **Administrator** | `admin` | Melihat dan mengelola semua catatan serta melihat daftar seluruh pengguna. Akun admin dibuat melalui Laravel Seeder, **bukan** melalui registrasi publik. |

### 3.2 Akun Uji Fiktif (Seeding)
Password akun uji **tidak boleh di-hardcode dalam teks terang di dokumentasi atau repositori Git**. Nilai password ditentukan melalui environment variable lokal (`.env`) atau input saat menjalankan seeder.

| Username | Role | Keterangan |
| --- | --- | --- |
| `admin_demo` | `admin` | Untuk pengujian hak akses admin, halaman admin, dan uji XSS tersimpan. |
| `user_a` | `user` | Pengguna reguler pertama (skenario pelaku uji IDOR). |
| `user_b` | `user` | Pengguna reguler kedua (skenario korban uji IDOR). **Menggunakan password yang sama dengan `user_a`** saat seeding agar dapat membuktikan bahwa hash Bcrypt keduanya berbeda karena salt acak. |

---

## 4. Stack Teknologi

| Komponen | Pilihan Teknologi | Keterangan |
| --- | --- | --- |
| Bahasa Pemrograman | PHP 8.2 / 8.3+ | Dijalankan secara lokal (PHP CLI / Laragon / Artisan serve) |
| Framework Web | Laravel 11 / 12 | Arsitektur MVC, Blade, Middleware, Policies, Validation |
| Basis Data | **SQLite 3** | File tunggal `database/database.sqlite` dengan `PRAGMA foreign_keys = ON` |
| Hashing Password | Bcrypt (`BCRYPT_ROUNDS=12`) | Melalui Laravel `Hash` / `bcrypt()` |
| Enkripsi Data Sensitif | **AES-256-GCM** | Layanan khusus `NoteEncryptionService` (ekstensi `openssl` PHP) |
| Manajemen Sesi | Laravel Database Session | `SESSION_DRIVER=database` tersimpan di tabel `sessions` SQLite |
| Pengujian Otomatis | PHPUnit / Pest (`php artisan test`) | Feature test & unit test fungsionalitas dan keamanan |
| Kontrol Versi | Git | Commit bertahap per ticket, bebas file rahasia |

---

## 5. Arsitektur Aplikasi Web

```text
+-------------------------------------------------------------------+
|                        Browser / Klien Web                        |
+---------------------------------+---------------------------------+
                                  | HTTP / HTTPS
                                  v
+-------------------------------------------------------------------+
|                    Aplikasi Web Laravel (MVC)                     |
|                                                                   |
|  [Middleware Layer]                                               |
|   - SecurityHeaders (CSP, X-Content-Type-Options, X-Frame-Options)|
|   - VerifyCsrfToken (Proteksi CSRF pada POST/PUT/DELETE)          |
|   - Authenticate & EnsureUserIsAdmin                              |
|                                                                   |
|  [Controller & Authorization Layer]                               |
|   - AuthController (Register, Login, Logout + Session Cleanup)    |
|   - NoteController + NotePolicy (Ownership Check / Anti-IDOR)     |
|   - SearchController (Parameterized Query / Anti-SQLi)            |
|   - AdminController (Manajemen User & Semua Catatan)              |
|                                                                   |
|  [Service & View Layer]                                           |
|   - NoteEncryptionService (AES-256-GCM + 12-byte Random Nonce)    |
|   - Blade Views (Auto-Escaping {{ }} / Anti-XSS)                  |
+---------------------------------+---------------------------------+
                                  | PDO SQLite
                                  v
+-------------------------------------------------------------------+
|               SQLite 3 (database/database.sqlite)                 |
|   - users (id, username, password, role, timestamps)              |
|   - notes (id, owner_id, title, content_enc, timestamps)          |
|   - sessions (id, user_id, ip_address, user_agent, payload, ...)  |
+-------------------------------------------------------------------+
```

---

## 6. Persyaratan Fungsional

| ID | Fitur | Deskripsi Detail | Prioritas |
| --- | --- | --- | --- |
| **FR-01** | **Registrasi** | Pengguna mendaftar dengan `username` unik (3–32 karakter, huruf/angka/underscore `^[a-zA-Z0-9_]+$`) dan `password` (8–72 karakter). Role bawaan selalu dipaksa menjadi `user`. | Wajib |
| **FR-02** | **Login** | Autentikasi dengan `username` dan `password`. Pesan error **harus generik** (mis. *"Username atau password tidak valid"*) tanpa membedakan mana yang salah. ID sesi diregenerasi saat berhasil login. | Wajib |
| **FR-03** | **Logout** | Dilakukan melalui metode `POST`. Menghapus baris sesi aktif dari tabel `sessions` SQLite, menginvalidasi sesi, dan meregenerasi token CSRF. | Wajib |
| **FR-04** | **Tambah Catatan** | Pengguna yang login dapat membuat catatan dengan `title` (teks biasa) dan `content` (diubah menjadi `content_enc` terenkripsi AES-256-GCM sebelum disimpan). | Wajib |
| **FR-05** | **Lihat Catatan** | Halaman daftar catatan dan detail catatan. Pengguna `user` hanya melihat catatan miliknya; `admin` dapat melihat semua catatan. Isi catatan didekripsi hanya saat ditampilkan kepada pihak yang berhak. | Wajib |
| **FR-06** | **Ubah Catatan** | Pemilik catatan atau `admin` dapat mengedit `title` dan `content`. Isi baru dienkripsi ulang dengan **nonce baru**. | Wajib |
| **FR-07** | **Hapus Catatan** | Pemilik catatan atau `admin` dapat menghapus catatan melalui metode `POST`/`DELETE` dengan token CSRF valid. | Wajib |
| **FR-08** | **Pencarian Catatan** | Pencarian berdasarkan `title` melalui `GET /search?q=` membaca dari SQLite. Pengguna `user` hanya mencari catatan miliknya; `admin` mencari di semua catatan. | Wajib |
| **FR-09** | **Kolom Teks Bebas** | `title` dan `content` mendukung input teks bebas dan dirender kembali di halaman daftar, detail, pencarian, form edit, dan halaman admin (sebagai titik verifikasi proteksi XSS). | Wajib |
| **FR-10** | **Halaman Admin** | Rute khusus `admin` untuk melihat daftar seluruh pengguna (tanpa hash password tampil di UI) dan daftar/pengelolaan seluruh catatan beserta nama pemiliknya. | Wajib |
| **FR-11** | **Seeding Data Uji** | Laravel Seeder untuk membuat `admin_demo`, `user_a`, `user_b`, beserta beberapa catatan fiktif terenkripsi. | Wajib |

> **Catatan Desain Pencarian:** Karena isi catatan (`content_enc`) dienkripsi dengan AES-256-GCM dan nonce acak, database SQLite tidak dapat melakukan pencarian `LIKE` terhadap isi catatan. Oleh karena itu, pencarian dilakukan hanya pada kolom `title` (teks biasa). Pengguna diarahkan agar tidak menaruh informasi rahasia pada judul catatan.

---

## 7. Model Data (SQLite)

Seluruh skema dikelola menggunakan Laravel Migrations pada database SQLite (`database/database.sqlite`), dengan `PRAGMA foreign_keys = ON`.

### 7.1 Tabel `users`
| Kolom | Tipe SQLite | Keterangan |
| --- | --- | --- |
| `id` | `INTEGER PRIMARY KEY AUTOINCREMENT` | Primary key |
| `username` | `TEXT NOT NULL UNIQUE` | Username unik (3–32 karakter) |
| `password` | `TEXT NOT NULL` | Hash Bcrypt (`$2y$12$...`), cost 12, salt acak otomatis |
| `role` | `TEXT NOT NULL DEFAULT 'user'` | Nilai hanya `'admin'` atau `'user'` |
| `created_at` | `DATETIME` | Timestamp pembuatan |
| `updated_at` | `DATETIME` | Timestamp pembaruan |

### 7.2 Tabel `notes`
| Kolom | Tipe SQLite | Keterangan |
| --- | --- | --- |
| `id` | `INTEGER PRIMARY KEY AUTOINCREMENT` | Primary key |
| `owner_id` | `INTEGER NOT NULL` | Foreign key ke `users(id)` (`ON DELETE CASCADE`), terindeks |
| `title` | `TEXT NOT NULL` | Judul catatan (teks biasa, terindeks untuk pencarian) |
| `content_enc` | `BLOB / TEXT NOT NULL` | Gabungan `nonce (12 byte) || tag (16 byte) || ciphertext` hasil AES-256-GCM (disimpan biner atau base64 yang terenkripsi penuh) |
| `created_at` | `DATETIME` | Timestamp pembuatan |
| `updated_at` | `DATETIME` | Timestamp pembaruan |

### 7.3 Tabel `sessions`
Menggunakan struktur standar Laravel `SESSION_DRIVER=database`:
- `id` (PRIMARY KEY, string)
- `user_id` (nullable integer, indexed)
- `ip_address`, `user_agent`, `payload`, `last_activity`

Memastikan seluruh sesi berada di server (SQLite) sehingga saat pengguna melakukan logout, baris sesi dihapus/diinvalidasi dan cookie lama tidak lagi berlaku.

---

## 8. Daftar Rute / Endpoint Aplikasi

| Metode | Path | Akses | Nama Rute (Saran) | Keterangan |
| --- | --- | --- | --- | --- |
| `GET` | `/` | Publik / Redirect | `home` | Redirect ke `/notes` jika login, atau `/login` jika belum |
| `GET`, `POST` | `/register` | Guest | `register` | Halaman dan proses registrasi (`user`) |
| `GET`, `POST` | `/login` | Guest | `login` | Halaman dan proses login |
| `POST` | `/logout` | Auth | `logout` | Hapus sesi di server dan invalidasi cookie |
| `GET` | `/notes` | Auth | `notes.index` | Daftar catatan (user: miliknya, admin: semua) |
| `GET`, `POST` | `/notes/new` | Auth | `notes.create`, `notes.store` | Form dan penyimpanan catatan baru |
| `GET` | `/notes/{note}` | Pemilik / Admin | `notes.show` | Detail catatan (dekripsi isi). **Titik uji IDOR** |
| `GET`, `POST`/`PUT` | `/notes/{note}/edit` | Pemilik / Admin | `notes.edit`, `notes.update` | Form dan proses ubah catatan |
| `POST`/`DELETE` | `/notes/{note}/delete` | Pemilik / Admin | `notes.destroy` | Hapus catatan |
| `GET` | `/search` | Auth | `notes.search` | Cari catatan berdasarkan judul (`?q=`). **Titik uji SQLi** |
| `GET` | `/admin/users` | Admin | `admin.users.index` | Daftar semua pengguna dan ringkasan catatan |
| `GET` | `/admin/notes` | Admin | `admin.notes.index` | Daftar semua catatan beserta pemiliknya |

---

## 9. Persyaratan Keamanan Aplikasi Web

Keamanan aplikasi wajib memenuhi spesifikasi berikut:

1. **Tabel Risiko Aplikasi Web (Referensi Desain):**
   - Aset utama yang dilindungi: kredensial (`users.password`), kerahasiaan isi catatan (`notes.content_enc`), integritas query & tampilan (`Search` & `Blade`), otorisasi kepemilikan (`notes.owner_id`), dan sesi pengguna (`sessions`).
2. **Password Hash + Salt (Bcrypt Cost 12):**
   - Menggunakan Bcrypt cost `12` (`BCRYPT_ROUNDS=12`).
   - Dilarang menyimpan plaintext, menggunakan MD5/SHA-1/SHA-256 polos, atau membuat algoritma hash sendiri.
   - Panjang password dibatasi 8–72 byte/karakter (mengikuti batas efektif Bcrypt).
   - Password tidak boleh muncul di log aplikasi, pesan error, atau view.
3. **Enkripsi Data Sensitif (AES-256-GCM):**
   - Kolom `notes.content_enc` dienkripsi menggunakan `AES-256-GCM` sebelum disimpan ke SQLite.
   - Menggunakan kunci simetris 256-bit (`NOTE_ENCRYPTION_KEY` di `.env`, tidak pernah masuk Git).
   - **Nonce 12-byte** dibangkitkan secara acak (`random_bytes(12)`) pada setiap proses enkripsi (baik saat tambah maupun ubah catatan), disimpan bersama tag autentikasi 16-byte dan ciphertext.
   - Disediakan `.env.example` dengan nilai kunci kosong/placeholder.
4. **Aman dari SQL Injection:**
   - Seluruh query SQLite (login, CRUD, pencarian `/search?q=`) wajib menggunakan Eloquent ORM atau Query Builder dengan *parameterized bindings* (`?`).
   - Dilarang keras menggabungkan string input pengguna langsung ke dalam `DB::select()`, `DB::statement()`, atau `whereRaw()`.
5. **Aman dari Cross-Site Scripting (XSS):**
   - Seluruh template Blade wajib menggunakan sintaks auto-escaping `{{ $var }}` di semua titik tampilan (daftar catatan, detail, hasil pencarian, nilai form edit, halaman admin).
   - Dilarang menggunakan `{!! $var !!}` pada data yang berasal dari input pengguna.
   - Aplikasi memasang header HTTP keamanan melalui middleware:
     - `X-Content-Type-Options: nosniff`
     - `X-Frame-Options: DENY`
     - `Content-Security-Policy: default-src 'self'; object-src 'none'; frame-ancestors 'none'`
     - `Referrer-Policy: strict-origin-when-cross-origin`
6. **Aman dari IDOR & Keamanan Sesi:**
   - Pemeriksaan kepemilikan data dilakukan di server menggunakan **Laravel Policy (`NotePolicy`)** pada `view`, `update`, dan `delete` (`$note->owner_id === $user->id || $user->isAdmin()`). Mengakses catatan milik pengguna lain harus mengembalikan `403 Forbidden`.
   - Pencarian di endpoint `/search` oleh `user` biasa harus menyertakan filter `where('owner_id', $user->id)`.
   - Cookie sesi dikonfigurasi dengan `HttpOnly = true`, `SameSite = 'lax'`, dan `Secure` (melalui `SESSION_SECURE_COOKIE` pada `.env`, diaktifkan saat berjalan via HTTPS).
   - ID sesi di-regenerate saat login dan dihapus dari tabel `sessions` SQLite saat logout.
7. **Simulasi Uji Keamanan Sebelum–Sesudah (Opsional / Mode Lab Lokal):**
   - Untuk mendukung kebutuhan demonstrasi mata kuliah (membandingkan kondisi rentan vs aman pada SQLi, XSS, dan IDOR), dapat disediakan mode demo lokal terisolasi (`SECURITY_DEMO_MODE=false` secara default dan hanya dapat aktif jika `APP_ENV=local`) serta *automated feature tests* di `tests/Feature/` yang membuktikan seluruh serangan gagal pada aplikasi utama.

---

## 10. Rencana Pengujian & Kriteria Penerimaan

| ID Uji | Aspek | Skenario Uji | Hasil yang Diharapkan |
| --- | --- | --- | --- |
| **T-01** | Registrasi & Auth | Daftar user baru (`user`), login salah password vs salah username | Registrasi sukses dengan role `user`; galat login selalu generik |
| **T-02** | Bcrypt + Salt | Seed `user_a` dan `user_b` dengan password identik, periksa tabel `users` SQLite | Kolom `password` diawali `$2y$12$` dan hash kedua user berbeda |
| **T-03** | AES-256-GCM | Simpan catatan rahasia, inspeksi raw kolom `content_enc` di SQLite | Teks asli tidak terbaca di DB; update isi menghasilkan nonce/ciphertext baru |
| **T-04** | SQL Injection | Cari `' OR 1=1 --` dan `' UNION SELECT ... --` di `/search?q=` | Diperlakukan sebagai string biasa, tidak membocorkan catatan user lain atau tabel `users` |
| **T-05** | XSS | Simpan `<script>alert('XSS')</script>` pada judul & isi catatan, buka di semua halaman | Muncul sebagai teks biasa (escaped), tidak dieksekusi browser |
| **T-06** | IDOR | Login `user_a`, akses `/notes/{id_milik_user_b}`, edit, atau delete | HTTP `403 Forbidden` |
| **T-07** | Sesi & Logout | Cek atribut cookie sesi, simpan cookie, logout, lalu kirim request ulang dengan cookie lama | `HttpOnly` & `SameSite=Lax` aktif; cookie lama ditolak (redirect ke `/login`) |
| **T-08** | Hak Akses Admin | Login `user_a` akses `/admin/users`; login `admin_demo` akses `/admin/users` & lihat semua catatan | `user_a` mendapat `403 Forbidden`; `admin_demo` berhasil melihat semua data |

---

## 11. Struktur Direktori Target

```text
Sistem Keamanan/
├── AGENTS.md                        # Panduan wajib AI Agent
├── PRD_230170056_Riski_Agustio.md   # PRD historis awal (referensi)
├── README.md                        # Panduan instalasi, akun uji, dan pengujian
├── docs/
│   ├── PRD.md                       # PRD aktif (Laravel + SQLite)
│   ├── PROGRESS.md                  # Pelacakan status seluruh ticket
│   └── tickets/                     # Ticket pengembangan berurutan
│       ├── TICKET-01-*.md
│       └── ...
├── app/
│   ├── Http/
│   │   ├── Controllers/             # AuthController, NoteController, SearchController, AdminController
│   │   └── Middleware/              # EnsureUserIsAdmin, SecurityHeaders
│   ├── Models/                      # User, Note
│   ├── Policies/                    # NotePolicy
│   └── Services/                    # NoteEncryptionService (AES-256-GCM)
├── database/
│   ├── database.sqlite              # File database SQLite (di-gitignore)
│   ├── migrations/
│   └── seeders/
├── resources/views/                 # Blade templates (auto-escaped)
├── routes/web.php
└── tests/Feature/                   # Pengujian fungsional & keamanan otomatis
```

---

## 12. Aturan Pengembangan & Kerahasiaan

1. File `.env`, `database/database.sqlite`, kunci enkripsi, dan file log **wajib** tercantum di `.gitignore` dan tidak pernah di-commit ke Git.
2. Seluruh pengembangan dikerjakan secara bertahap mengikuti daftar ticket di `docs/tickets/` dan selalu memperbarui `docs/PROGRESS.md`.
3. Dilarang melakukan pengujian keamanan terhadap sistem atau jaringan di luar lingkungan pengembangan lokal milik sendiri.
