# AGENTS.md — Panduan AI Agent (CatatanAman)

Dokumen ini adalah panduan wajib bagi setiap AI Agent yang bekerja di repositori **CatatanAman**. Bacalah dokumen ini beserta [docs/PRD.md](docs/PRD.md) dan [docs/PROGRESS.md](docs/PROGRESS.md) **sebelum** menulis kode atau mengeksekusi ticket apa pun.

---

## 1. Konteks Project

- **Nama Aplikasi:** CatatanAman (Aplikasi Web Catatan Pribadi dengan Kontrol Keamanan Berlapis).
- **Fokus Lingkup Pengembangan Aplikasi:** Pengembangan aplikasi web menggunakan **Laravel (PHP)** dan **SQLite** (seluruh ticket `TICKET-01` s.d. `TICKET-14`).
- **Panduan Deployment Server & Klien (Terpisah):** Apabila user secara eksplisit mengarahkan AI Agent untuk men-setup server Linux VM atau klien Windows, ikuti secara berurutan panduan khusus di [docs/linux-setup.md](docs/linux-setup.md) (server Ubuntu, SSH, Nginx HTTPS, hardening, `ufw`, backup/restore) dan [docs/windows-setup.md](docs/windows-setup.md) (host Windows `https://project-1.test` & `nmap`). Jangan pernah memulai pekerjaan infrastruktur tanpa permintaan eksplisit user, dan **wajib tanyakan password `sudo`** jika belum diberikan.
- **Status Awal Repositori:** Sebelum `TICKET-01` dikerjakan, direktori utama hanya berisi dokumentasi (`AGENTS.md`, `docs/`, dan file referensi awal `PRD_230170056_Riski_Agustio.md`).

---

## 2. Stack Teknologi & Lingkungan

| Komponen | Spesifikasi |
| --- | --- |
| **Framework** | Laravel (PHP 8.2 / 8.3+) |
| **Database** | SQLite 3 (`database/database.sqlite`) — **wajib tetap menggunakan SQLite** |
| **View / Frontend** | Blade Templates + CSS minimal fungsional (tanpa framework SPA besar) |
| **Session Driver** | `database` (`sessions` table di SQLite) |
| **Password Hash** | Bcrypt dengan `BCRYPT_ROUNDS=12` |
| **Enkripsi Data** | `AES-256-GCM` via `NoteEncryptionService` (kunci 256-bit di `.env`) |
| **Testing** | PHPUnit / Pest melalui `php artisan test` |

---

## 3. Struktur Aplikasi Target

```text
├── AGENTS.md                        # Panduan AI Agent ini
├── docs/
│   ├── PRD.md                       # Product Requirements Document (Laravel + SQLite)
│   ├── PROGRESS.md                  # Pelacak status semua ticket
│   └── tickets/                     # Daftar ticket pengembangan berurutan
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php
│   │   │   ├── NoteController.php
│   │   │   ├── SearchController.php
│   │   │   └── AdminController.php
│   │   └── Middleware/
│   │       ├── EnsureUserIsAdmin.php
│   │       └── SecurityHeaders.php
│   ├── Models/
│   │   ├── User.php
│   │   └── Note.php
│   ├── Policies/
│   │   └── NotePolicy.php
│   └── Services/
│       └── NoteEncryptionService.php
├── database/
│   ├── database.sqlite              # Tidak di-commit ke Git
│   ├── migrations/
│   └── seeders/
├── resources/views/
│   ├── layouts/app.blade.php
│   ├── auth/
│   ├── notes/
│   └── admin/
├── routes/web.php
└── tests/
    ├── Unit/
    └── Feature/
```

---

## 4. Aturan Pengembangan & Keamanan Wajib

1. **Database SQLite & Foreign Keys:**
   - Gunakan koneksi `sqlite` pada `.env` dan `config/database.php`.
   - Pastikan `foreign_key_constraints => true` aktif di SQLite agar `ON DELETE CASCADE` berjalan.
2. **Keamanan Autentikasi & Password:**
   - `BCRYPT_ROUNDS=12` wajib aktif.
   - Validasi registrasi: `username` unik 3–32 karakter (`alpha_dash` / `^[a-zA-Z0-9_]+$`), `password` 8–72 karakter.
   - Registrasi publik **selalu** memaksa `role = 'user'`; jangan izinkan input `role` dari form registrasi (cegah mass assignment).
   - Pesan error login harus **generik** (tidak membedakan username tidak ditemukan vs password salah).
3. **Enkripsi Isi Catatan (AES-256-GCM):**
   - Isi catatan (`notes.content_enc`) wajib dienkripsi lewat `NoteEncryptionService` sebelum disimpan dan didekripsi hanya saat ditampilkan kepada pemilik atau admin.
   - Setiap enkripsi (tambah maupun edit) **wajib** memakai nonce acak 12-byte baru (`random_bytes(12)`).
   - Kunci enkripsi (`NOTE_ENCRYPTION_KEY`) diambil dari `.env`, tidak pernah di-hardcode di kode atau commit ke Git.
4. **Anti-SQL Injection:**
   - Semua query database wajib menggunakan Eloquent ORM atau Query Builder dengan parameter binding.
   - **Dilarang keras** menggabungkan variabel input pengguna langsung ke string SQL (`DB::select("... $var ...")`, `whereRaw("... $var ...")`).
5. **Anti-XSS:**
   - Gunakan `{{ $variable }}` pada seluruh Blade template.
   - **Dilarang keras** menggunakan `{!! $variable !!}` untuk data yang berasal dari input pengguna (`title`, `content`, `username`, query pencarian `q`).
   - Pastikan header keamanan (`X-Content-Type-Options`, `X-Frame-Options`, `Content-Security-Policy`, `Referrer-Policy`) diterapkan lewat middleware `SecurityHeaders`.
6. **Anti-IDOR & Keamanan Sesi:**
   - Gunakan `NotePolicy` (`$this->authorize(...)` atau `Gate::authorize(...)`) pada setiap endpoint `show`, `edit`, `update`, dan `destroy` catatan.
   - Query daftar catatan dan pencarian `/search` untuk role `user` wajib memfilter `owner_id = Auth::id()`.
   - Logout wajib memakai `POST`, memanggil `Auth::logout()`, `$request->session()->invalidate()`, dan `$request->session()->regenerateToken()`, sehingga baris sesi di tabel `sessions` terhapus/tidak berlaku.
7. **Kerahasiaan Repositori:**
   - File `.env`, `database/database.sqlite`, key, dan password akun uji tidak boleh masuk ke Git atau ditulis dalam plaintext di dokumentasi.
   - Gunakan `.env.example` sebagai template konfigurasi.

---

## 5. Cara Mengerjakan Ticket (Workflow Wajib AI Agent)

Setiap ticket di `docs/tickets/` dirancang kecil dan berurutan. Ikuti alur berikut tanpa melompati langkah:

### Langkah 1: Persiapan (Sebelum Ngoding)
1. Baca [docs/PRD.md](docs/PRD.md) untuk memahami konteks fitur dan batasan keamanan.
2. Baca `AGENTS.md` (dokumen ini) untuk memahami aturan teknis.
3. Baca [docs/PROGRESS.md](docs/PROGRESS.md) untuk melihat ticket mana yang sudah selesai dan ticket mana yang harus dikerjakan berikutnya.
4. Buka file ticket target di `docs/tickets/TICKET-XX-*.md`. Pastikan **seluruh dependensi ticket** sudah berstatus `Done` di `docs/PROGRESS.md`.

### Langkah 2: Mulai Ticket
1. Ubah status ticket pada `docs/PROGRESS.md` dari `Todo` menjadi `In Progress`.
2. Ikuti seluruh **Detail Tugas** pada ticket tersebut secara rapi dan modular. Jangan mengerjakan ticket lain di luar scope ticket aktif kecuali memang diminta eksplisit oleh user.

### Langkah 3: Verifikasi
1. Jalankan pemeriksaan sesuai jenis perubahan:
   - Migrasi/Seeder: `php artisan migrate` / `php artisan test`
   - Kode & Fitur: `php artisan test` (tulis atau perbarui test terkait)
   - Cek route & blade: pastikan tidak ada `{!! !!}` pada input user dan tidak ada raw SQL concatenation.
2. Pastikan seluruh **Checklist Penyelesaian** pada file ticket terpenuhi.

### Langkah 4: Penutupan Ticket (Wajib!)
1. Tandai checklist `[x]` pada file ticket terkait (atau catat bukti verifikasi ringkas bila relevan).
2. **Wajib perbarui `docs/PROGRESS.md`**:
   - Ubah status ticket menjadi `Done`.
   - Isi tanggal selesai dan catatan singkat hasil/verifikasi.
   - Perbarui ringkasan progres keseluruhan di bagian atas `docs/PROGRESS.md`.
3. Laporkan kepada user ticket yang telah diselesaikan dan sebutkan ticket berikutnya sesuai urutan.
