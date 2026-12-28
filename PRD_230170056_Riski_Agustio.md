# Product Requirements Document (PRD)

## CatatanAman: Aplikasi Web Catatan Pribadi yang Diamankan di Server Linux

| Item | Keterangan |
| --- | --- |
| **Mata kuliah** | Keamanan Sistem Komputer, S1 Teknik Informatika |
| **Jenis tugas** | Project Perorangan Pengganti UTS |
| **Penulis** | Riski Agustio |
| **NIM** | 230170056 |
| **Tema (digit NIM terakhir = 6)** | Catatan pribadi |
| **Basis data** | **SQLite 3** |
| **Nama pengguna VM** | `riski0056` (nama depan + 4 digit terakhir NIM) |
| **Versi dokumen** | 1.0 (draf awal) |
| **Tanggal** | 5 Desember 2026 |

---

## 1. Ringkasan

CatatanAman adalah aplikasi web sederhana untuk menyimpan catatan pribadi. Pengguna mendaftar, login, lalu menambah, melihat, mengubah, menghapus, dan mencari catatan miliknya. Admin dapat melihat dan mengelola semua catatan.

Aplikasi berjalan di VM Ubuntu LTS dan diamankan sampai memenuhi **10 syarat keamanan** pada tugas. Penilaian ada pada keamanannya, bukan tampilannya, jadi antarmuka dibuat minimal dan fungsional.

Hasil yang harus ada di akhir:

1. Aplikasi web berjalan lewat HTTPS di VM Ubuntu dengan data fiktif.
2. Server Linux yang dikeraskan dan dilindungi firewall.
3. Bukti bahwa 10 syarat terpenuhi, termasuk perbandingan sebelum dan sesudah.
4. Laporan, kode, dan video demo (lihat Bagian 13).

## 2. Latar Belakang, Tujuan, dan Metrik

### 2.1 Tujuan

- Membangun aplikasi dengan fitur minimal sesuai tema: registrasi/login, dua peran, CRUD catatan, pencarian, dan satu kolom teks bebas.
- Menerapkan 10 syarat keamanan dan membuktikannya dengan tangkapan layar, keluaran terminal, dan potongan kode.
- Membuat dua versi kode, yaitu **rentan** (hanya di localhost) dan **aman**, agar serangan bisa didemokan lalu terbukti gagal setelah perbaikan.
- Mampu menjelaskan setiap langkah dan baris kode saat tanya jawab.

### 2.2 Non-tujuan

- Tampilan yang bagus, responsif, atau memakai framework front-end besar.
- Fitur di luar kebutuhan tugas (berbagi catatan, lampiran besar, notifikasi, email, pemulihan password).
- Penerbitan sertifikat dari CA tepercaya (cukup self-signed).
- Pengujian terhadap jaringan atau situs lain di luar VM/laptop sendiri.

### 2.3 Metrik keberhasilan

| Metrik | Target |
| --- | --- |
| Syarat keamanan terpenuhi dan terbukti | 10 dari 10 (maks. 80 poin) |
| Syarat 6-10 punya perbandingan sebelum dan sesudah | 5 dari 5 |
| Password asli ada di basis data, log, atau repositori | 0 |
| Kunci (`APP_KEY`, `key.pem`, `backup.pass`) ada di repositori | 0 |
| Restore backup terbukti (jumlah baris atau hash cocok) | Berhasil |
| Durasi video demo | ≤ 5 menit |
| Jumlah commit Git bertahap | ≥ 10 |

## 3. Pengguna dan Peran

| Peran | Hak akses |
| --- | --- |
| **Pengguna biasa** (`user`) | Registrasi sendiri. CRUD dan pencarian hanya pada catatan miliknya. |
| **Admin** (`admin`) | Melihat dan mengelola semua catatan dan akun. Akun admin dibuat lewat skrip seeding, **tidak** lewat registrasi publik. |
| **Penyerang (hanya untuk uji)** | Peran fiktif pada uji SQLi, XSS, IDOR, dan nmap, dilakukan hanya di lingkungan milik sendiri. |

Akun uji fiktif (password ditentukan saat seeding, tidak ditulis di PRD atau repositori):

| Username | Peran | Catatan |
| --- | --- | --- |
| `admin_demo` | admin | Untuk demo hak admin dan uji XSS tersimpan |
| `user_a` | user | Pelaku pada uji IDOR |
| `user_b` | user | Korban pada uji IDOR. **Memakai password yang sama dengan `user_a`** agar hash-nya bisa dibandingkan (syarat 2) |

## 4. Lingkup

**Termasuk:** aplikasi web, basis data SQLite, Nginx sebagai reverse proxy HTTPS, hardening Ubuntu, firewall `ufw`, backup terenkripsi dengan cron, serta versi rentan dan versi aman untuk uji SQLi/XSS/IDOR.

**Tidak termasuk:** deployment ke internet, domain publik, dan database server terpisah.

## 5. Stack Teknologi

Teknologi bebas menurut tugas. Pilihan berikut adalah asumsi yang cocok dengan contoh kode di dokumen tugas (Python/Flask).

| Komponen | Pilihan |
| --- | --- |
| OS server | Ubuntu 24.04 LTS, RAM ≥ 2 GB, jaringan host-only |
| Bahasa dan framework | Python 3 dan Flask |
| Akses basis data | Modul `sqlite3` bawaan Python (kueri ditulis langsung agar demo SQLi jelas) |
| **Basis data** | **SQLite 3** (berkas `/opt/app/data/app.db`) |
| Hash password | `bcrypt` (cost 12) |
| Enkripsi data | `cryptography` (AES-GCM, kunci 256 bit) |
| Server aplikasi | Gunicorn dengan systemd |
| Reverse proxy dan TLS | Nginx dengan sertifikat self-signed (OpenSSL) |
| Firewall | `ufw` |
| Backup | `sqlite3 .backup`, `tar`, `openssl enc`, `cron` |
| Pemindai | `nmap` (dari klien uji), `Lynis` (opsional) |
| Kontrol versi | Git (repositori privat) |

## 6. Arsitektur

```
 Klien uji (host / VM kedua)
 192.168.56.1
        |
        |  HTTPS 443   (SSH 22 hanya dari IP klien)
        v
 +--------------------------------------------------+
 | VM Ubuntu LTS  (user VM: riski0056)  192.168.56.10|
 |                                                  |
 |  [ufw: default deny incoming]                    |
 |        |                                         |
 |  Nginx :443 (TLS self-signed, header keamanan)   |
 |        |  proxy_pass                             |
 |  Gunicorn + Flask  127.0.0.1:8000  (user appsvc) |
 |        |                                         |
 |  SQLite  /opt/app/data/app.db                    |
 |                                                  |
 |  cron 02:00 -> backup.sh -> /backup (terenkripsi)|
 +--------------------------+-----------------------+
                            |  scp/rsync
                            v
              Lokasi backup terpisah: VM kedua / klien uji / flash disk
```

Alamat IP di atas adalah contoh untuk jaringan host-only. Sesuaikan dengan lingkungan sebenarnya dan cantumkan IP dan port yang dipakai di laporan.

| Port | Layanan | Kondisi akhir |
| --- | --- | --- |
| 22/tcp | SSH | Terbuka hanya dari IP klien uji |
| 443/tcp | Nginx (HTTPS) | Terbuka |
| 80/tcp | HTTP | **Ditutup** (Nginx tidak listen di port 80) |
| 8000/tcp | Gunicorn | Hanya `127.0.0.1`, tidak terlihat dari luar |

## 7. Persyaratan Fungsional

| ID | Persyaratan | Prioritas |
| --- | --- | --- |
| FR-01 | **Registrasi**: username unik (3-32 karakter, huruf/angka/underscore) dan password 8-72 byte. Peran bawaan selalu `user`. | Wajib |
| FR-02 | **Login** dengan pesan galat generik (tidak membedakan username salah atau password salah). | Wajib |
| FR-03 | **Logout** yang mengakhiri sesi di server. | Wajib |
| FR-04 | **Tambah catatan**: judul (teks biasa) dan isi (dienkripsi). | Wajib |
| FR-05 | **Lihat catatan**: daftar dan halaman detail. Pengguna biasa hanya melihat miliknya, admin melihat semua. | Wajib |
| FR-06 | **Ubah catatan** oleh pemilik atau admin. | Wajib |
| FR-07 | **Hapus catatan** oleh pemilik atau admin (lewat metode POST). | Wajib |
| FR-08 | **Pencarian** catatan berdasarkan judul, membaca dari SQLite. Pengguna biasa hanya mencari di catatan miliknya. | Wajib |
| FR-09 | **Kolom teks bebas** (judul dan isi catatan) ditampilkan kembali di halaman. Dipakai untuk uji XSS. | Wajib |
| FR-10 | **Halaman admin**: daftar semua pengguna dan semua catatan beserta pemiliknya. | Wajib |
| FR-11 | **Seeding**: skrip pembuat 1 admin dan 2 pengguna uji beserta beberapa catatan fiktif. | Wajib |

Catatan desain: isi catatan terenkripsi sehingga tidak bisa dicari lewat `LIKE` di SQL. Karena itu pencarian hanya mencakup **judul**, yang disimpan sebagai teks biasa. Konsekuensinya: **jangan menaruh informasi rahasia di judul**.

## 8. Model Data (SQLite)

```sql
PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,                 -- hash bcrypt ($2b$12$...), salt ada di dalam hash
    role          TEXT    NOT NULL DEFAULT 'user'
                  CHECK (role IN ('admin', 'user')),
    created_at    TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE notes (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title       TEXT    NOT NULL,                   -- teks biasa, dipakai pencarian
    content_enc BLOB    NOT NULL,                   -- nonce (12 byte) || ciphertext+tag (AES-GCM)
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT    NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_notes_owner ON notes(owner_id);
CREATE INDEX idx_notes_title ON notes(title);

-- Sesi di sisi server agar logout benar-benar mengakhiri sesi (syarat 10)
CREATE TABLE sessions (
    id         TEXT    PRIMARY KEY,                 -- token acak (secrets.token_urlsafe(32))
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at TEXT    NOT NULL DEFAULT (datetime('now')),
    expires_at TEXT    NOT NULL                     -- mis. 30 menit sejak aktivitas terakhir
);
```

| Tabel | Data sensitif | Perlindungan |
| --- | --- | --- |
| `users.password_hash` | Kredensial | bcrypt + salt (syarat 2) |
| `notes.content_enc` | **Isi catatan** (data sensitif tema ini) | AES-GCM 256 bit (syarat 3) |
| `notes.owner_id` | Kepemilikan data | Dicek di server pada tiap permintaan (syarat 10) |
| `sessions.id` | Token sesi | Acak, kedaluwarsa, dihapus saat logout (syarat 10) |

Berkas `app.db` berada di `/opt/app/data/` (pemilik `appsvc`, mode `700`) dan **tidak** dimasukkan ke Git.

## 9. Daftar Endpoint

| Metode | Path | Akses | Keterangan |
| --- | --- | --- | --- |
| GET, POST | `/register` | Publik | Registrasi pengguna biasa |
| GET, POST | `/login` | Publik | Login, membuat sesi baru |
| POST | `/logout` | Login | Hapus sesi di server dan di cookie |
| GET | `/notes` | Login | Daftar catatan (pengguna: miliknya, admin: semua) |
| GET, POST | `/notes/new` | Login | Tambah catatan |
| GET | `/notes/<id>` | Pemilik / admin | Detail catatan (isi didekripsi). **Titik uji IDOR** |
| GET, POST | `/notes/<id>/edit` | Pemilik / admin | Ubah catatan |
| POST | `/notes/<id>/delete` | Pemilik / admin | Hapus catatan |
| GET | `/search?q=` | Login | Cari berdasarkan judul. **Titik uji SQLi** |
| GET | `/admin/users` | Admin | Daftar pengguna |

## 10. Persyaratan Keamanan (Syarat 1-10)

Setiap syarat bernilai 8 poin. Skala: 8 = benar, lengkap, dan terbukti; 6 = bukti atau penjelasan kurang; 4 = sebagian benar; 2 = dicoba tetapi tidak berfungsi; 0 = tidak ada.

Ringkasan keterkaitan:

| Syarat | Topik | Pertemuan | Komponen utama | Sebelum/sesudah wajib? |
| --- | --- | --- | --- | --- |
| 1 | Tabel risiko | P1 | Dokumen | Tidak |
| 2 | Hash + salt | P2 | Aplikasi (bcrypt) | Tidak |
| 3 | AES-GCM | P2 | Aplikasi (cryptography) | Tidak |
| 4 | HTTPS self-signed | P2, P4 | Nginx, OpenSSL | Tidak |
| 5 | Hardening Linux | P3 | OS, SSH, permission | Tidak |
| 6 | Firewall default deny | P4 | ufw, nmap | **Ya** |
| 7 | Backup dan restore | P5 | Skrip, cron | Tidak (bukti 3 tahap) |
| 8 | SQL Injection | P6 | Aplikasi | **Ya** |
| 9 | XSS | P6 | Template | **Ya** |
| 10 | IDOR dan sesi | P6 | Aplikasi, cookie | **Ya** |

### SR-01. Tabel Risiko (P1)

**Tujuan.** Menunjukkan aset apa yang dilindungi dan apa yang mengancamnya, sebelum memasang kontrol.

**Syarat dari tugas:** 5 aset dan 5 risiko dengan kolom Aset, Ancaman, Kelemahan, Dampak, Prinsip CIA, Kontrol, Syarat terkait. Setiap prinsip C, I, A punya minimal satu risiko. Kontrol merujuk minimal 5 syarat berbeda dan memuat minimal 1 kontrol korektif. Ditambah 3-5 kalimat alasan risiko tertinggi. Maksimal 1 halaman di laporan.

**Draf tabel risiko (disesuaikan dengan CatatanAman):**

| # | Aset | Ancaman | Kelemahan | Dampak | CIA | Kontrol | Syarat |
| --- | --- | --- | --- | --- | --- | --- | --- |
| R1 | Tabel `users` di `app.db` | Peretas eksternal menyalin berkas DB | Password tersimpan teks asli | Tinggi | Confidentiality | Hash bcrypt + salt unik | 2 |
| R2 | Kolom `notes.content_enc` dan lalu lintas jaringan | Penyadapan jaringan atau pembacaan berkas DB | Isi catatan dan sesi terbaca jelas | Tinggi | Confidentiality | AES-GCM 256 bit dan HTTPS | 3, 4 |
| R3 | Kode aplikasi dan data catatan | Penyerang menyisipkan masukan berbahaya atau mengubah ID | Kueri gabungan string, template tanpa escape, tanpa cek pemilik | Tinggi | Integrity | Query berparameter, output escaping, cek kepemilikan | 8, 9, 10 |
| R4 | Server/VM Ubuntu | Pemindaian port dan brute force SSH | Semua port terbuka, login root diizinkan | Sedang | Availability | Hardening SSH dan firewall default deny | 5, 6 |
| R5 | Berkas `app.db` dan backup | Ransomware atau penghapusan data | Backup satu server dan belum diuji | Tinggi | Availability | Backup terenkripsi di lokasi lain dan uji restore (**korektif**) | 7 |

**Draf paragraf risiko tertinggi (3-5 kalimat):** Risiko tertinggi adalah R3 karena satu celah pada masukan dapat sekaligus membocorkan data (confidentiality) dan mengubah atau menghapus data (integrity). SQL injection pada pencarian memungkinkan penyerang membaca seluruh tabel, termasuk milik pengguna lain, tanpa akses ke server. IDOR membuat penyerang cukup mengganti angka pada URL untuk membaca catatan orang lain. Karena serangan ini dilakukan lewat aplikasi yang memang terbuka bagi pengguna, firewall dan hardening OS saja tidak cukup untuk menghentikannya.

**Kriteria penerimaan**
- [ ] 5 aset dan 5 risiko spesifik pada aplikasi, bukan kalimat generik.
- [ ] Ada risiko untuk C, I, dan A.
- [ ] Kontrol merujuk ≥ 5 syarat berbeda dan ada ≥ 1 kontrol korektif.
- [ ] Paragraf alasan risiko tertinggi 3-5 kalimat.

### SR-02. Password dengan Hash + Salt (P2)

**Implementasi**
- Registrasi: `bcrypt.hashpw(password.encode(), bcrypt.gensalt(rounds=12))`, simpan hasilnya di `users.password_hash`.
- Login: ambil baris pengguna lewat query berparameter, lalu `bcrypt.checkpw(password.encode(), hash)`.
- Validasi panjang password 8-72 byte (bcrypt hanya memproses 72 byte pertama).
- Dilarang membuat algoritma sendiri dan dilarang MD5/SHA-1/SHA-256 polos.
- Password tidak pernah dicatat di log, tidak muncul di galat, dan tidak ada di basis data.

**Uji:** daftarkan `user_a` dan `user_b` dengan password yang sama, lalu tampilkan isi tabel.

**Bukti:** potongan kode registrasi dan verifikasi login. Tangkapan layar `SELECT id, username, password_hash FROM users;` yang menunjukkan kolom berisi hash dan dua pengguna dengan password sama memiliki hash berbeda.

**Kriteria penerimaan**
- [ ] Tidak ada password asli di basis data atau log.
- [ ] Memakai hash lambat dengan salt otomatis.
- [ ] Dua pengguna dengan password sama menghasilkan hash berbeda.
- [ ] Panjang minimal 8 karakter ditegakkan saat registrasi.

### SR-03. Satu Data Sensitif Dienkripsi dengan AES-GCM (P2)

**Data yang dienkripsi (tema Catatan pribadi):** kolom **isi catatan** (`notes.content_enc`).

**Implementasi**
- Kunci 256 bit dibuat sekali: `python3 -c "import os; print(os.urandom(32).hex())"`, lalu disimpan sebagai `APP_KEY` di `/opt/app/.env` (mode `600`, pemilik `appsvc`, masuk `.gitignore`).
- Enkripsi: `nonce = os.urandom(12)` **baru untuk setiap enkripsi**, `ct = AESGCM(key).encrypt(nonce, teks.encode(), None)`, simpan `nonce + ct` ke kolom BLOB.
- Dekripsi: `nonce, ct = data[:12], data[12:]`, dilakukan hanya saat catatan ditampilkan kepada pemilik atau admin.
- Sertakan berkas `.env.example` (tanpa isi kunci asli) di repositori.

**Penjelasan risiko kunci (2-3 kalimat untuk laporan):** jika kunci hilang, semua isi catatan tidak dapat dipulihkan karena AES-GCM tidak punya jalan pintas. Jika kunci bocor bersama salinan basis data, penyerang dapat mendekripsi seluruh catatan. Karena itu kunci harus disimpan terpisah dari kode dan dari backup basis data.

**Bukti:** tangkapan layar kolom `content_enc` di SQLite (tidak terbaca) dan catatan yang sama terbaca di aplikasi oleh pengguna berhak. Potongan kode enkripsi dan dekripsi. Isi `.gitignore` yang memuat `.env`. Isi `APP_KEY` **disensor**.

**Kriteria penerimaan**
- [ ] Data tersimpan terenkripsi di basis data.
- [ ] Nonce 12 byte unik per enkripsi dan disimpan bersama ciphertext.
- [ ] Kunci tidak ada di kode maupun repositori.
- [ ] Penjelasan risiko kunci hilang atau bocor benar.

### SR-04. HTTPS dengan Sertifikat Buatan Sendiri (P2, P4)

**Implementasi**
- Buat sertifikat self-signed:
  ```bash
  openssl req -x509 -newkey rsa:2048 -nodes -keyout key.pem -out cert.pem -days 365 \
    -subj "/CN=localhost" -addext "subjectAltName=DNS:localhost,IP:192.168.56.10"
  chmod 600 key.pem
  ```
  Penambahan `subjectAltName` bersifat opsional, tetapi membantu peramban modern membaca identitas server.
- Pasang di Nginx (berkas di `/etc/ssl/catatan/`, `key.pem` mode `600` milik root, tidak masuk repositori):

  ```nginx
  server {
      listen 443 ssl;
      server_name _;

      ssl_certificate     /etc/ssl/catatan/cert.pem;
      ssl_certificate_key /etc/ssl/catatan/key.pem;
      ssl_protocols       TLSv1.2 TLSv1.3;

      add_header X-Content-Type-Options nosniff always;
      add_header Content-Security-Policy "default-src 'self'; object-src 'none'; frame-ancestors 'none'" always;

      location / {
          proxy_pass http://127.0.0.1:8000;
          proxy_set_header Host $host;
          proxy_set_header X-Forwarded-Proto https;
          proxy_set_header X-Real-IP $remote_addr;
      }
  }
  ```
- **Keputusan:** port 80 **ditutup** (Nginx tidak listen di 80 dan `ufw` tidak mengizinkannya). Sebelum itu, pada tahap awal boleh ada blok `listen 80` dengan `return 301 https://$host$request_uri;` untuk membuktikan redirect.
- Ketentuan tulisan 3 kalimat: peramban memberi peringatan karena sertifikat tidak ditandatangani CA yang dipercaya sistem, sehingga keaslian server tidak bisa diverifikasi, dan sertifikat CA tepercaya menjamin identitas lewat rantai kepercayaan.

**Bukti:** tangkapan layar peramban dengan `https://` dan detail sertifikat (penerbit, masa berlaku, algoritma). Bukti redirect atau port 80 tertutup.

**Kriteria penerimaan**
- [ ] Aplikasi hanya dapat diakses aman lewat `https://`.
- [ ] `key.pem` bermode `600` dan tidak ada di repositori.
- [ ] Redirect 80 ke 443 terbukti, atau port 80 tertutup.
- [ ] Penjelasan peringatan peramban dan perbedaan dengan CA tepercaya benar.

### SR-05. Server Linux Dikeraskan (P3)

**Implementasi**
- **Snapshot VM dulu** sebelum mengubah SSH.
- Akun admin non-root `admin_app` (grup `sudo`) dan akun layanan `appsvc` tanpa shell login:
  ```bash
  sudo adduser admin_app && sudo usermod -aG sudo admin_app
  sudo adduser --system --no-create-home --shell /usr/sbin/nologin appsvc
  ```
- Permission:
  | Jalur | Pemilik | Mode |
  | --- | --- | --- |
  | `/opt/app/.env` | `appsvc` | `600` |
  | `/etc/ssl/catatan/key.pem` | `root` | `600` |
  | `/opt/app/data/` (berisi `app.db`) | `appsvc` | `700` |
  | Direktori kode `/opt/app/secure/` | `admin_app:appsvc` | `750` (tidak bisa ditulis others) |
- SSH di `/etc/ssh/sshd_config`: `PermitRootLogin no` dan `MaxAuthTries 3`. Bila sudah memakai kunci SSH, `PasswordAuthentication no` boleh diaktifkan.
- `sudo apt update && sudo apt upgrade`, lalu matikan layanan yang tidak perlu.
- Gunicorn berjalan sebagai `appsvc` lewat unit systemd:
  ```ini
  [Unit]
  Description=CatatanAman (Gunicorn)
  After=network.target

  [Service]
  User=appsvc
  Group=appsvc
  WorkingDirectory=/opt/app/secure
  EnvironmentFile=/opt/app/.env
  ExecStart=/opt/app/venv/bin/gunicorn -w 2 -b 127.0.0.1:8000 app:app
  NoNewPrivileges=true
  PrivateTmp=true
  Restart=on-failure

  [Install]
  WantedBy=multi-user.target
  ```
- Opsional: jalankan **Lynis** sebelum dan sesudah, lalu catat *hardening index*.

**Bukti:** keluaran `id appsvc`, `ls -l` pada `.env` dan `key.pem`, `sudo sshd -T | grep -E "permitrootlogin|maxauthtries"`, dan `systemctl list-units --type=service --state=running`. Tunjukkan juga bahwa proses Gunicorn berjalan sebagai `appsvc` (`ps -eo user,cmd | grep gunicorn`).

**Kriteria penerimaan**
- [ ] Aplikasi tidak berjalan sebagai root.
- [ ] Permission berkas rahasia sesuai tabel.
- [ ] SSH tanpa login root dan `MaxAuthTries 3`.
- [ ] Sistem sudah diperbarui dan layanan tidak perlu dimatikan.

### SR-06. Firewall Default Deny (P4)

**Implementasi**
1. Dari klien uji, jalankan `nmap -sV 192.168.56.10` **sebelum** firewall aktif dan simpan keluarannya (jaringan lab milik sendiri saja).
2. Atur `ufw`:
   ```bash
   sudo ufw default deny incoming
   sudo ufw default allow outgoing
   sudo ufw allow from 192.168.56.1 to any port 22 proto tcp   # SSH dulu, sebelum enable
   sudo ufw allow 443/tcp
   sudo ufw enable && sudo ufw status verbose
   ```
3. Jalankan `nmap` lagi **sesudah** firewall aktif.
4. Isi tabel perbandingan dan tulis 3 kalimat tentang perubahan dan serangan jaringan yang berkurang.

**Tabel perbandingan (target):**

| Port | Layanan | Sebelum | Sesudah |
| --- | --- | --- | --- |
| 22/tcp | SSH | open | open hanya dari IP klien (dari IP lain filtered) |
| 80/tcp | HTTP | open (redirect sementara) | filtered |
| 443/tcp | HTTPS | open | open |
| 8000/tcp | Gunicorn (uji) | open bila di-bind `0.0.0.0` sementara | tidak terlihat (bind `127.0.0.1` dan diblokir ufw) |

Catatan: dari IP klien yang diizinkan, port 22 tetap terlihat `open`. Untuk menunjukkan efek pembatasan SSH, jalankan nmap dari IP lain (mis. VM kedua).

**Bukti:** keluaran nmap sebelum dan sesudah, `sudo ufw status verbose`, tabel perbandingan, dan penjelasan.

**Kriteria penerimaan**
- [ ] Kebijakan default deny incoming aktif.
- [ ] Hanya SSH (dibatasi IP klien) dan 443 yang diizinkan.
- [ ] Hasil nmap sebelum dan sesudah berbeda dan dijelaskan dengan benar.

### SR-07. Backup Otomatis dan Uji Restore (P5)

**Implementasi**
- Skrip `scripts/backup.sh` (dijalankan sebagai root lewat cron): ambil salinan konsisten SQLite dengan `sqlite3 /opt/app/data/app.db ".backup '/tmp/app_$TGL.db'"`, kemas bersama berkas unggahan (bila ada) dan konfigurasi, enkripsi dengan `openssl enc -aes-256-cbc -pbkdf2 -salt` (kata sandi dari `/root/backup.pass`, mode `600`), catat SHA-256 ke `daftar_hash.txt`, lalu hapus berkas sementara.
- Jadwal: `0 2 * * * /opt/app/scripts/backup.sh`. Salin hasilnya ke **lokasi berbeda** dari server (VM kedua, klien uji, atau flash disk) dengan `scp`/`rsync`.
- **Uji restore** (`scripts/restore.sh`):
  1. Catat jumlah baris (`SELECT COUNT(*) FROM notes;`) atau hash data.
  2. Hapus sebagian data uji.
  3. Restore dari backup terenkripsi (verifikasi hash, dekripsi, ganti berkas DB).
  4. Verifikasi jumlah baris atau hash kembali sama.
  5. Catat durasi restore (`time ./restore.sh`).
- Tulis 2 kalimat: backup di server yang sama berisiko pada ransomware karena berkas backup ikut terenkripsi atau terhapus bersama data utama.
- Opsional: uji ClamAV dengan berkas EICAR di VM terisolasi.

**Bukti:** isi skrip backup, keluaran `crontab -l`, daftar berkas backup beserta hash, dan **tiga tangkapan layar** (data sebelum dihapus, setelah dihapus, setelah restore).

**Kriteria penerimaan**
- [ ] Backup terenkripsi dan hash tercatat.
- [ ] Terjadwal otomatis dengan cron.
- [ ] Salinan tersimpan di lokasi berbeda dari server.
- [ ] Restore terbukti berhasil dengan verifikasi.

### SR-08. Aman dari SQL Injection (P6)

| | Versi rentan (`vulnerable/`, hanya localhost) | Versi aman (`secure/`) |
| --- | --- | --- |
| Pencarian | `"... AND title LIKE '%" + q + "%'"` | `cur.execute("... AND title LIKE ?", (f"%{q}%",))` |
| Login | `"SELECT * FROM users WHERE username='" + u + "'"` | `cur.execute("SELECT * FROM users WHERE username = ?", (u,))` |

**Demo serangan (versi rentan):**
- Pencarian dengan `' OR 1=1 --` menampilkan catatan milik semua pengguna.
- Contoh `UNION` untuk menampilkan isi tabel pengguna: `' UNION SELECT id, username || ':' || password_hash FROM users --` (jumlah kolom harus sama dengan kueri asli, yaitu `id` dan `title`).
- Catatan desain: karena password sudah di-hash (syarat 2), bypass login ala `' OR '1'='1` tidak otomatis berhasil di versi rentan. Demo utama SQLi ada pada pencarian. Ini juga menunjukkan bahwa hash dan enkripsi tetap melindungi data yang bocor.

**Versi aman:** seluruh kueri yang memakai masukan pengguna diganti query berparameter. Tidak boleh tersisa kueri hasil penggabungan string (cek dengan pencarian kode: `grep -rnE "execute\(.*(\+|f\"|%)" secure/`).

**Bukti:** potongan kode sebelum dan sesudah, tangkapan layar serangan berhasil (rentan) dan gagal (aman).

**Kriteria penerimaan**
- [ ] Serangan berhasil di versi rentan.
- [ ] Masukan yang sama gagal di versi aman.
- [ ] Tidak ada lagi kueri gabungan string di versi aman.

### SR-09. Aman dari XSS (P6)

| | Versi rentan | Versi aman |
| --- | --- | --- |
| Template | `{{ catatan.isi \| safe }}` dan `{{ catatan.judul \| safe }}` | `{{ catatan.isi }}` (escape otomatis Jinja2) |

**Demo serangan:** simpan `<script>alert('XSS')</script>` pada judul atau isi catatan di akun uji sendiri. Kotak peringatan muncul saat halaman dibuka di versi rentan. Uji juga skenario admin membuka daftar semua catatan.

**Versi aman:** hapus semua filter `safe`/`raw`, biarkan escaping otomatis aktif, dan skrip tampil sebagai teks biasa. Opsional: header Content-Security-Policy (sudah dipasang di Nginx pada SR-04). Perbaikan harus berlaku di **semua tempat** data pengguna ditampilkan (daftar, detail, hasil pencarian, halaman admin, dan nilai awal formulir ubah).

**Bukti:** tangkapan layar kotak peringatan (rentan) dan teks biasa (aman), serta potongan template sebelum dan sesudah.

**Kriteria penerimaan**
- [ ] Skrip berjalan di versi rentan.
- [ ] Skrip tampil sebagai teks di semua halaman pada versi aman.
- [ ] Tidak ada filter `safe`/`raw` tersisa (`grep -rn "safe" secure/templates/`).

### SR-10. Aman dari IDOR dan Sesi Lemah (P6)

**Versi rentan:** `/notes/<id>` hanya mengecek bahwa pengguna sudah login, tidak mengecek pemilik. Cookie sesi tanpa flag keamanan.

**Demo serangan:** login sebagai `user_a`, lalu ubah URL ke `/notes/3` (milik `user_b`). Isi catatan `user_b` terlihat.

**Versi aman**
- Pemeriksaan di server pada **setiap** akses data (detail, ubah, hapus, pencarian):
  ```python
  if note["owner_id"] != current_user["id"] and current_user["role"] != "admin":
      abort(403)
  ```
- Cookie sesi berisi token acak dengan flag `HttpOnly`, `Secure`, `SameSite=Lax`:
  ```python
  app.config.update(SESSION_COOKIE_HTTPONLY=True,
                    SESSION_COOKIE_SECURE=True,
                    SESSION_COOKIE_SAMESITE="Lax")
  ```
  Bila memakai tabel `sessions`, atur flag yang sama pada `set_cookie`.
- ID sesi baru dibuat setiap login, dan sesi kedaluwarsa otomatis.
- **Logout** menghapus baris sesi di server. Uji: salin cookie sebelum logout, logout, lalu gunakan cookie lama (mis. dengan `curl`). Hasilnya harus ditolak.
- Cek flag cookie lewat Developer Tools (tab Application atau Storage).

**Bukti:** tangkapan layar sebelum (data orang lain terlihat) dan sesudah (ditolak 403), tangkapan layar flag cookie, potongan kode pemeriksaan kepemilikan, serta bukti cookie lama ditolak setelah logout.

**Kriteria penerimaan**
- [ ] Pemeriksaan hak akses dilakukan di server pada setiap permintaan data.
- [ ] Cookie sesi memiliki `HttpOnly`, `Secure`, `SameSite=Lax`.
- [ ] Logout benar-benar mengakhiri sesi.

## 11. Rencana Pengujian Sebelum dan Sesudah

| ID | Syarat | Langkah uji | Hasil di versi rentan / kondisi awal | Hasil di versi aman / kondisi akhir |
| --- | --- | --- | --- | --- |
| T-06 | 6 | `nmap -sV <IP_SERVER>` dari klien uji | Port 22, 80, 443 (dan 8000) terbuka | Hanya 22 (dari IP klien) dan 443 |
| T-08a | 8 | Cari `' OR 1=1 --` | Catatan semua pengguna muncul | Tidak ada hasil (dianggap teks biasa) |
| T-08b | 8 | Cari `' UNION SELECT id, username \|\| ':' \|\| password_hash FROM users --` | Daftar username dan hash muncul | Tidak ada hasil |
| T-09 | 9 | Simpan `<script>alert('XSS')</script>` lalu buka halaman | Kotak peringatan muncul | Tampil sebagai teks biasa |
| T-10a | 10 | Login `user_a`, buka `/notes/3` | Catatan milik `user_b` terlihat | HTTP 403 |
| T-10b | 10 | Periksa cookie sesi di Developer Tools | Tanpa HttpOnly/Secure/SameSite | Ketiganya aktif |
| T-10c | 10 | Pakai cookie lama setelah logout | Masih dianggap login | Ditolak, diarahkan ke login |
| T-07 | 7 | Hapus data uji, restore dari backup | Data hilang | Jumlah baris atau hash kembali sama |

Semua pengujian hanya dilakukan di VM atau laptop milik sendiri.

## 12. Struktur Repositori dan Konfigurasi

```
catatan-aman/
├── vulnerable/            # versi rentan (hanya localhost, tidak di-deploy)
│   ├── app.py
│   └── templates/
├── secure/                # versi aman (yang di-deploy di belakang Nginx)
│   ├── app.py
│   ├── schema.sql
│   ├── seed.py
│   └── templates/
├── scripts/
│   ├── backup.sh
│   └── restore.sh
├── config/
│   ├── nginx/catatan.conf
│   ├── systemd/catatan.service
│   ├── ufw_rules.sh
│   └── sshd_config.snippet
├── docs/                  # laporan (.md), tangkapan layar, hasil nmap
├── .env.example           # tanpa nilai asli
├── .gitignore
└── README.md
```

`.gitignore` minimal:

```
.env
*.pem
*.db
password.txt
backup.pass
backup/
*.enc
venv/
__pycache__/
```

**README** memuat: cara menjalankan aplikasi, daftar akun uji fiktif (tanpa password asli), dan penjelasan beda versi rentan dan versi aman.

**Rencana commit bertahap (minimal 10):**

1. Inisialisasi repositori, `.gitignore`, `README`
2. Skema SQLite dan seeding
3. Registrasi dan login (versi dasar)
4. CRUD catatan
5. Pencarian dan kolom teks bebas
6. Hash bcrypt (syarat 2)
7. Enkripsi AES-GCM (syarat 3)
8. Konfigurasi Nginx HTTPS (syarat 4)
9. Hardening dan unit systemd (syarat 5)
10. Aturan firewall (syarat 6)
11. Skrip backup dan restore (syarat 7)
12. Demo dan perbaikan SQLi, XSS, IDOR (syarat 8-10)
13. Laporan akhir

## 13. Hasil Akhir yang Dikumpulkan (Hasil Akhir Nomor 4)

### A. Laporan

- Ditulis dalam **format Markdown** (`230170056_Riski_Agustio_Laporan.md`). Karena ketentuan tugas meminta PDF, ekspor ke PDF sebelum dikumpulkan, misalnya:
  ```bash
  pandoc 230170056_Riski_Agustio_Laporan.md -o 230170056_Riski_Agustio_Laporan.pdf \
    -V geometry:a4paper -V fontsize=11pt
  ```
- Ketentuan PDF: A4, font 11-12 pt, maksimal 6 halaman isi, lampiran bukti maksimal 4 halaman.
- Struktur: Sampul → 1. Ringkasan (maks. 1/2 halaman) → 2. Arsitektur singkat (diagram dengan IP dan port) → 3. Syarat 1-10 → 4. Risiko tersisa → 5. Refleksi dan deklarasi bantuan (AI/teman/sumber) → Daftar pustaka.
- Format tetap tiap syarat: **Apa yang dilakukan** (2-4 kalimat), **Bukti** (gambar atau keluaran terminal berketerangan), **Mengapa ini aman** (2-3 kalimat dengan istilah materi), dan **Sebelum dan sesudah** (khusus syarat 6-10).

**Aturan bukti**
- Tangkapan layar terbaca dan dipotong seperlunya.
- Tiap kelompok bukti menampilkan `whoami; date` (pengguna VM `riski0056`).
- Jangan tampilkan password asli, isi kunci privat, atau isi `APP_KEY`. Sensor bagian rahasia.
- Beri keterangan gambar dan rujuk di teks.

### B. Kode dan Konfigurasi

- Repositori Git privat (beri akses dosen) atau `230170056_Riski_Agustio_Kode.zip`.
- Isi: kode versi rentan dan aman (folder terpisah), skrip backup, konfigurasi Nginx/ufw/sshd, dan README.
- Wajib ada `.gitignore`. Jangan sertakan `.env`, `key.pem`, `password.txt`, atau berkas backup asli.

### C. Video Demo (maks. 5 menit, MP4, minimal 720p)

| Menit | Isi | Tips |
| --- | --- | --- |
| 0:00-0:30 | Perkenalan (nama, NIM, tema). `whoami; date` di server | Singkat dan jelas |
| 0:30-1:30 | Demo aplikasi via HTTPS: login admin dan pengguna, tambah dan cari catatan | Perlihatkan alamat `https://` |
| 1:30-3:15 | Demo syarat 2-7: tabel hash, data terenkripsi, sertifikat, id/permission/SSH, ufw dan nmap, restore backup | ±15-20 detik per syarat |
| 3:15-4:30 | Sebelum dan sesudah syarat 8-10: SQLi, XSS, IDOR | Serangan berhasil dulu, baru perbaikan |
| 4:30-5:00 | Penutup: satu risiko tersisa dan rencana perbaikannya | Jangan lewat 5 menit |

Rekam layar dengan narasi suara (wajah tidak wajib), perbesar font terminal dan peramban, dan jangan tampilkan password asli atau isi kunci. Nama berkas: `230170056_Riski_Agustio_Video.mp4` atau tautan *unlisted*.

## 14. Jadwal dan Penilaian

| Waktu | Target |
| --- | --- |
| **Minggu 1** | Aplikasi dasar jalan (login, CRUD, pencarian). Syarat 1-3 selesai. Snapshot VM dibuat. |
| **Minggu 2** | Server diamankan dan HTTPS aktif. Syarat 4-7 selesai (SSH dan firewall dikerjakan setelah snapshot). |
| **Minggu 3** | Syarat 8-10, laporan, dan video. Kumpulkan di akhir minggu. |
| **Minggu 4** | Tanya jawab singkat 5-10 menit per mahasiswa. |

| Komponen | Poin | Yang dinilai |
| --- | --- | --- |
| 10 syarat keamanan | 80 | 8 poin per syarat |
| Laporan | 5 | Struktur lengkap, bukti terbaca, penjelasan benar |
| Video | 5 | Durasi, urutan, dan kejelasan demo |
| Tanya jawab | 10 | Mampu menjelaskan pekerjaan sendiri |
| **Total** | **100** | |

Keterlambatan: minus 5 poin per hari (maksimal 3 hari). AI atau bantuan teman boleh dipakai untuk belajar, tetapi setiap langkah dan kode harus bisa dijelaskan. Bila tidak, nilai syarat terkait dapat dikurangi.

**Bahan latihan tanya jawab:** mengapa password perlu salt; fungsi nonce pada AES-GCM; arti default deny; cara membuktikan backup bisa dipulihkan; tunjukkan satu perbaikan IDOR di kodemu.

## 15. Risiko Proyek dan Mitigasi

| Risiko | Mitigasi |
| --- | --- |
| Terkunci dari server karena salah konfigurasi SSH/ufw | Snapshot VM sebelum mengubah SSH dan firewall. Izinkan SSH **sebelum** `ufw enable`. Siapkan akses konsol VM. |
| Kunci atau password ikut ter-commit | `.gitignore` sejak commit pertama. Cek `git status` dan `git diff --cached` sebelum commit. |
| Versi rentan terekspos | Jalankan hanya di `127.0.0.1`, tidak dipasang di Nginx, dan jangan diunggah ke internet. |
| Backup tidak bisa dipulihkan | Uji restore dan verifikasi hash. |
| `APP_KEY` atau `backup.pass` hilang | Simpan salinan di tempat aman di luar repositori. Tanpa `APP_KEY`, catatan terenkripsi tidak dapat dipulihkan. |
| Waktu mepet | Ikuti urutan kerja dan target mingguan. |

## 16. Risiko Tersisa (Draf untuk Laporan)

1. **Sertifikat self-signed**: peramban memberi peringatan dan keaslian server tidak dijamin. Rencana: pakai CA internal atau Let's Encrypt jika kelak punya domain.
2. **Tidak ada pembatasan percobaan login** (rate limiting atau lockout): brute force aplikasi masih mungkin. Rencana: tambahkan pembatas laju dan penundaan eksponensial.
3. **Kunci AES statis tanpa rotasi** dan tidak ada perlindungan CSRF berbasis token (hanya `SameSite=Lax`). Rencana: rotasi kunci berkala dan token CSRF pada setiap formulir.

## 17. Asumsi dan Pertanyaan Terbuka

**Asumsi**
- Tema ditentukan dari digit terakhir NIM `230170056` (6), yaitu **Catatan pribadi**.
- Stack: Python/Flask, SQLite, Nginx, Gunicorn, di Ubuntu 24.04 LTS.
- IP `192.168.56.x` adalah contoh jaringan host-only.
- Pencarian hanya mencakup judul karena isi catatan terenkripsi.

**Perlu dikonfirmasi ke dosen**
- Apakah laporan boleh dikumpulkan dalam format `.md`, atau harus PDF? (Rencana: tulis dalam `.md` dan ekspor ke PDF.)
- Apakah repositori Git privat diterima, atau harus ZIP?

## 18. Daftar Periksa Sebelum Mengumpulkan

- [ ] Laporan, kode, dan video dinamai `230170056_Riski_Agustio_...`.
- [ ] Setiap syarat punya bukti, penjelasan, dan (syarat 6-10) perbandingan sebelum-sesudah.
- [ ] Tidak ada password asli, kunci, atau data pribadi nyata di laporan, kode, maupun video.
- [ ] Setiap bukti menampilkan `whoami; date` dengan pengguna `riski0056`.
- [ ] Video ≤ 5 menit dan dapat dibuka dosen.
- [ ] Minimal 10 commit Git bertahap.
- [ ] Tabel deklarasi bantuan (AI/teman/sumber) diisi jujur.
- [ ] Siap menjelaskan setiap langkah dan baris kode saat tanya jawab.

## Lampiran: Aturan Wajib (Pelanggaran = Nilai 0)

1. Semua pengujian hanya di VM/laptop milik sendiri. Dilarang memindai atau menyerang jaringan kampus atau situs orang lain.
2. Dilarang membuat atau memakai malware nyata. Gunakan data fiktif dan jangan unggah password atau kunci ke repositori.
3. Versi rentan hanya dijalankan di localhost dan tidak diunggah ke internet.
