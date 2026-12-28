# PROGRESS.md — Pelacakan Progres Pengembangan CatatanAman

> **Aturan Wajib AI Agent:**
> 1. Baca [PRD.md](PRD.md) dan [AGENTS.md](../AGENTS.md) **sebelum** mengerjakan ticket.
> 2. Ubah status ticket ke `In Progress` saat mulai mengerjakan, dan pastikan semua dependensinya sudah `Done`.
> 3. Setelah checklist penyelesaian pada file ticket terpenuhi, **wajib** perbarui file ini (`Done`, tanggal, catatan singkat, dan ringkasan angka).

---

## Ringkasan Progres

| Metrik | Jumlah |
| --- | --- |
| **Total Ticket** | 14 |
| **Sudah Selesai (`Done`)** | 14 |
| **Sedang Dikerjakan (`In Progress`)** | 0 |
| **Belum Dikerjakan (`Todo`)** | 0 |
| **Ticket Berikutnya** | *Semua ticket selesai (14/14)* |

---

## Daftar Ticket Berurutan

| ID | Judul Ticket | Dependensi | Status | Tanggal Selesai | Catatan |
| --- | --- | --- | --- | --- | --- |
| [TICKET-01](tickets/TICKET-01-inisialisasi-laravel-sqlite.md) | Inisialisasi Proyek Laravel & Konfigurasi SQLite | `-` | `Done` | `2026-12-07` | Laravel 13.45.0 + SQLite (`FK=1`), `.env` & `.gitignore` siap |
| [TICKET-02](tickets/TICKET-02-skema-migrasi-sqlite.md) | Skema Database & Migrasi SQLite | `TICKET-01` | `Done` | `2026-12-07` | Tabel `users`, `notes` (`ON DELETE CASCADE`), & `sessions` terverifikasi |
| [TICKET-03](tickets/TICKET-03-model-relasi-seeder.md) | Model Eloquent, Relasi, & Seeder Akun Uji | `TICKET-02` | `Done` | `2026-12-07` | Model `User`/`Note`, seeder `admin_demo`/`user_a`/`user_b` (`$2y$12$`, hash unik) |
| [TICKET-04](tickets/TICKET-04-layanan-enkripsi-aes-gcm.md) | Layanan Enkripsi Catatan AES-256-GCM | `TICKET-01`, `TICKET-03` | `Done` | `2026-12-07` | `NoteEncryptionService` (nonce 12B, tag 16B), seeder catatan terenkripsi, 4 unit test lulus |
| [TICKET-05](tickets/TICKET-05-layout-blade-konfigurasi-sesi.md) | Layout Blade Dasar & Konfigurasi Keamanan Sesi/Cookie | `TICKET-01` | `Done` | `2026-12-07` | Sesi `database`, `HttpOnly`, `SameSite=Lax`, lifetime 30m, layout & CSS lokal siap |
| [TICKET-06](tickets/TICKET-06-fitur-registrasi-bcrypt.md) | Fitur Registrasi Pengguna & Validasi Bcrypt Cost 12 | `TICKET-03`, `TICKET-05` | `Done` | `2026-12-07` | Registrasi `/register`, validasi username/72B, hash Bcrypt cost 12, role terkunci `user` |
| [TICKET-07](tickets/TICKET-07-fitur-login-logout-sesi.md) | Fitur Login, Logout Server-Side, & Pesan Galat Generik | `TICKET-06` | `Done` | `2026-12-07` | Login `/login` (galat generik, regenerasi sesi) & logout hapus sesi SQLite |
| [TICKET-08](tickets/TICKET-08-daftar-dan-tambah-catatan.md) | Fitur Daftar & Tambah Catatan Pribadi (Enkripsi Otomatis) | `TICKET-04`, `TICKET-07` | `Done` | `2026-12-07` | Daftar `/notes` (per role) & tambah `/notes/new` terenkripsi AES-256-GCM |
| [TICKET-09](tickets/TICKET-09-detail-ubah-hapus-proteksi-idor.md) | Detail, Ubah, Hapus Catatan & Proteksi IDOR (NotePolicy) | `TICKET-08` | `Done` | `2026-12-07` | CRUD detail/edit/hapus dengan `NotePolicy` (`403` anti-IDOR) & nonce baru saat edit |
| [TICKET-10](tickets/TICKET-10-pencarian-aman-sqli.md) | Fitur Pencarian Catatan (Aman dari SQL Injection) | `TICKET-08` | `Done` | `2026-12-07` | Pencarian `/search` parameterized query, scoped per role, tahan SQLi & XSS |
| [TICKET-11](tickets/TICKET-11-halaman-admin-otorisasi.md) | Halaman Admin & Middleware Otorisasi Peran | `TICKET-07`, `TICKET-09` | `Done` | `2026-12-07` | Middleware `admin` (`403`), `/admin/users` & `/admin/notes` tanpa bocor hash password |
| [TICKET-12](tickets/TICKET-12-proteksi-xss-security-headers.md) | Proteksi XSS Menyeluruh & Middleware Security Headers | `TICKET-09`, `TICKET-10`, `TICKET-11` | `Done` | `2026-12-07` | `SecurityHeaders` global (`CSP`, `nosniff`, `DENY`), 0 `{!! !!}` di seluruh view |
| [TICKET-13](tickets/TICKET-13-suite-pengujian-keamanan.md) | Suite Pengujian Keamanan & Fungsionalitas (`php artisan test`) | `TICKET-12` | `Done` | `2026-12-07` | 42 tests (283 assertions) mencakup T-01 s.d. T-08 seluruhnya lulus |
| [TICKET-14](tickets/TICKET-14-simulasi-lab-lokal-readme.md) | Mode Simulasi Uji Sebelum-Sesudah (Local Lab) & Finalisasi README | `TICKET-13` | `Done` | `2026-12-08` | Lab `/lab/*` terkunci (`404` default), README lengkap, audit & 44 tests lulus |

---

## Ringkasan Status per Kategori

### Sedang Dikerjakan (`In Progress`)
- *Belum ada.*

### Sudah Selesai (`Done`)
- `TICKET-01`: Inisialisasi Proyek Laravel & Konfigurasi SQLite (`2026-12-07`)
- `TICKET-02`: Skema Database & Migrasi SQLite (`2026-12-07`)
- `TICKET-03`: Model Eloquent, Relasi, & Seeder Akun Uji (`2026-12-07`)
- `TICKET-04`: Layanan Enkripsi Catatan AES-256-GCM (`2026-12-07`)
- `TICKET-05`: Layout Blade Dasar & Konfigurasi Keamanan Sesi/Cookie (`2026-12-07`)
- `TICKET-06`: Fitur Registrasi Pengguna & Validasi Bcrypt Cost 12 (`2026-12-07`)
- `TICKET-07`: Fitur Login, Logout Server-Side, & Pesan Galat Generik (`2026-12-07`)
- `TICKET-08`: Fitur Daftar & Tambah Catatan Pribadi (Enkripsi Otomatis) (`2026-12-07`)
- `TICKET-09`: Detail, Ubah, Hapus Catatan & Proteksi IDOR (NotePolicy) (`2026-12-07`)
- `TICKET-10`: Fitur Pencarian Catatan (Aman dari SQL Injection) (`2026-12-07`)
- `TICKET-11`: Halaman Admin & Middleware Otorisasi Peran (`2026-12-07`)
- `TICKET-12`: Proteksi XSS Menyeluruh & Middleware Security Headers (`2026-12-07`)
- `TICKET-13`: Suite Pengujian Keamanan & Fungsionalitas (`php artisan test`) (`2026-12-07`)
- `TICKET-14`: Mode Simulasi Uji Sebelum-Sesudah (Local Lab) & Finalisasi README (`2026-12-08`)

### Belum Dikerjakan (`Todo`)
- *Tidak ada — seluruh ticket (`TICKET-01` s.d. `TICKET-14`) telah selesai.*
