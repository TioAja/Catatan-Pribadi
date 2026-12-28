# Panduan Setup Server Linux Ubuntu (AI Agent Runbook)

Dokumen ini adalah panduan **berurutan** (*step-by-step*) untuk men-deploy, mengamankan (*hardening*), mengonfigurasi HTTPS (`https://project-1.test`), firewall `ufw`, SSH, backup/restore otomatis, dan memasang perintah screenshot 1-kalimat (`bukti-3`, `bukti-4`, `bukti-5`) pada **VM Ubuntu LTS** untuk aplikasi **CatatanAman (Laravel + SQLite)**.

> **Catatan Pemisahan Dokumen:**
> Dokumen ini **khusus sisi server Linux (VM Ubuntu)**. Konfigurasi sisi host **Windows** (mapping domain `https://project-1.test`, instalasi `nmap`, dan perintah `bukti-1` / `bukti-2`) berada pada file terpisah di [docs/windows-setup.md](windows-setup.md).

---

## Protokol Wajib AI Agent (Baca Sebelum Eksekusi)

1. **Jalankan Secara Berurutan (Tahap 0 → Tahap 9):**
   - Jangan melompati tahap. Urutan SSH → Deploy App → HTTPS Nginx → Hardening → UFW Firewall → Backup/Restore dirancang agar server tidak terkunci dan bukti sebelum/sesudah valid.
2. **Aturan Password `sudo` (Wajib Tanya User Jika Belum Diketahui):**
   - Hampir seluruh tahap instalasi dan hardening memerlukan hak akses `sudo`.
   - Sebelum menjalankan perintah `sudo` pertama kali, periksa apakah sesi sudah punya izin `sudo -n true` atau apakah user sudah memberikan password `sudo` di percakapan aktif.
   - **Jika password `sudo` tidak diketahui oleh AI Agent, BERHENTI dan tanyakan kembali kepada user.** Jangan menebak, jangan hardcode, dan jangan menyimpan password ke file atau Git.
   - Saat mengeksekusi `sudo` menggunakan password dari user, nonaktifkan pencatatan history shell (`set +o history`) dan kirim password lewat `stdin` (`printf '%s\n' "$SUDO_PASS" | sudo -S <command>`), lalu bersihkan variabel setelah selesai (`unset SUDO_PASS`).
3. **Kerahasiaan Kredensial & Kunci:**
   - Dilarang keras menuliskan password `sudo`, password akun uji (`SEED_ADMIN_PASSWORD`, `SEED_USER_PASSWORD`), `APP_KEY`, `NOTE_ENCRYPTION_KEY`, isi `/root/backup.pass`, atau `key.pem` ke dokumentasi, log output yang tampil ke layar, maupun repositori Git.
4. **Titik Koordinasi dengan Windows (Pause Checkpoints):**
   - **Setelah Tahap 1 (SSH):** Beritahu user cara koneksi SSH dari Windows (`ssh <VM_USER>@<VM_IP>`).
   - **Sebelum `ufw enable` pada Tahap 7:** Minta user menjalankan `bukti-1` di Windows untuk mengambil **Screenshot 1 (`nmap` sebelum firewall)**.
   - **Setelah `ufw enable` pada Tahap 7:** Minta user menjalankan `bukti-2` di Windows untuk mengambil **Screenshot 2 (`nmap` sesudah firewall)**.

---

## Ringkasan 5 Perintah Screenshot (1-Kalimat)

| Perintah | Lokasi Jalan | Fungsi Screenshot |
| --- | --- | --- |
| `bukti-1` | **Windows** (lihat [docs/windows-setup.md](windows-setup.md)) | **Screenshot 1:** Hasil `nmap -sV <VM_IP>` **sebelum** firewall `ufw` aktif |
| `bukti-2` | **Windows** (lihat [docs/windows-setup.md](windows-setup.md)) | **Screenshot 2:** Hasil `nmap -sV <VM_IP>` **sesudah** firewall `ufw` aktif |
| `bukti-3` | **Linux VM** (dipasang di Tahap 8) | **Screenshot 3:** Data SQLite sebelum dihapus + jalankan **backup data** terenkripsi & tampilkan hash SHA-256 |
| `bukti-4` | **Linux VM** (dipasang di Tahap 8) | **Screenshot 4:** **Hapus data** uji di SQLite + tampilkan bukti jumlah baris dan isi tabel setelah dihapus |
| `bukti-5` | **Linux VM** (dipasang di Tahap 8) | **Screenshot 5:** **Restore data** dari backup terenkripsi + verifikasi hash, durasi, & data pulih kembali |

---

## Tahap 0: Deteksi Lingkungan VM & Cek Izin `sudo`

1. Kumpulkan informasi lingkungan VM saat ini:
   ```bash
   whoami
   hostname
   lsb_release -a
   ip -br addr
   ```
2. Catat variabel berikut untuk digunakan sepanjang panduan:
   - `VM_USER`: hasil `whoami` (misalnya `riski0056`).
   - `VM_IP`: IP interface host-only/jaringan lab Ubuntu yang terhubung ke Windows (contoh umum VirtualBox host-only: `192.168.56.10`).
   - `CLIENT_IP`: IP host Windows pada subnet yang sama (contoh: `192.168.56.1`). Jika AI Agent belum mengetahui `CLIENT_IP` yang aktif di Windows, tanyakan atau cek koneksi masuk nanti (`who` / `ss` setelah SSH terhubung).
   - `APP_DOMAIN`: `project-1.test`.
3. Periksa akses `sudo`:
   ```bash
   sudo -n true 2>/dev/null && echo "SUDO_READY" || echo "SUDO_PASSWORD_REQUIRED"
   ```
   - Jika hasilnya `SUDO_PASSWORD_REQUIRED` dan user belum memberikan password `sudo`, **berhenti dan minta password `sudo` kepada user terlebih dahulu**.
4. Perbarui indeks paket dan sistem dasar:
   ```bash
   sudo apt update && sudo apt upgrade -y
   ```

---

## Tahap 1: Setup SSH & Informasi Koneksi ke User

> **Tujuan:** Menyiapkan akses SSH agar server VM dapat dikelola dan diuji dari host Windows sebelum aturan firewall dan hardening SSH diterapkan.

1. Instal dan aktifkan layanan OpenSSH Server:
   ```bash
   sudo apt install -y openssh-server
   sudo systemctl enable --now ssh
   ```
2. Verifikasi layanan SSH aktif dan mendengarkan port `22`:
   ```bash
   sudo systemctl status ssh --no-pager
   ss -tlnp | grep :22
   ```
3. Ambil IP jaringan lab VM dan username aktif:
   ```bash
   echo "VM_USER=$(whoami)"
   ip -4 -br addr show | awk '$1 != "lo" {print $1, $3}'
   ```
4. **CHECKPOINT WAJIB — Beritahu User Cara Koneksi SSH:**
   Setelah SSH aktif, **hentikan sejenak eksekusi** (atau laporkan dengan jelas kepada user sebelum lanjut ke hardening) dengan format berikut:
   - **Username VM:** `<VM_USER>`
   - **IP Address VM:** `<VM_IP>`
   - **Perintah SSH dari Windows PowerShell / CMD:**
     ```powershell
     ssh <VM_USER>@<VM_IP>
     ```
   - **Langkah saat pertama kali login:** ketik `yes` ketika muncul konfirmasi *fingerprint*, lalu masukkan password user VM `<VM_USER>`.
   - *(Opsional direkomendasikan sebelum hardening SSH)*: jika user ingin login pakai SSH Key dari Windows, arahkan untuk menjalankan di Windows:
     ```powershell
     if (!(Test-Path "$env:USERPROFILE\.ssh\id_ed25519.pub")) { ssh-keygen -t ed25519 }
     type "$env:USERPROFILE\.ssh\id_ed25519.pub" | ssh <VM_USER>@<VM_IP> "mkdir -p ~/.ssh && chmod 700 ~/.ssh && cat >> ~/.ssh/authorized_keys && chmod 600 ~/.ssh/authorized_keys"
     ```
   - Setelah user siap / mengonfirmasi (atau meminta langsung lanjut), lanjutkan ke **Tahap 2**.

---

## Tahap 2: Akun Administrasi, Akun Layanan (`appsvc`), & Struktur Direktori

> **Tujuan:** Memisahkan akun operasional aplikasi (`appsvc` tanpa shell login) dari akun administrasi dan `root` (prinsip *least privilege*, Syarat 5).

1. Buat akun admin non-root `admin_app` (jika belum ada) dan akun layanan `appsvc`:
   ```bash
   id admin_app &>/dev/null || sudo adduser --disabled-password --gecos "Admin App" admin_app
   sudo usermod -aG sudo admin_app
   id appsvc &>/dev/null || sudo adduser --system --group --no-create-home --shell /usr/sbin/nologin appsvc
   ```
   *(Catatan: Jika Anda ingin `admin_app` bisa login password saat darurat via konsol, set password via `sudo passwd admin_app` secara interaktif; jika tetap memakai `<VM_USER>` sebagai akun utama SSH, pastikan `<VM_USER>` tetap berada di grup `sudo`.)*
2. Siapkan direktori target aplikasi, sertifikat TLS, dan backup:
   ```bash
   sudo mkdir -p /opt/catatan-aman
   sudo mkdir -p /etc/ssl/catatan
   sudo mkdir -p /backup
   sudo chmod 700 /backup
   ```

---

## Tahap 3: Instalasi Nginx, PHP 8.3 (FPM), SQLite 3, & Composer

1. Instal seluruh paket web server, PHP-FPM, ekstensi SQLite/OpenSSL/mbstring, dan utilitas:
   ```bash
   sudo apt install -y nginx sqlite3 git unzip curl \
     php-fpm php-sqlite3 php-mbstring php-xml php-curl php-zip php-bcmath php-cli
   ```
2. Deteksi dan pastikan versi PHP minimal **8.3** (Laravel 13 mensyaratkan PHP `^8.3`; Ubuntu 24.04 LTS sudah menyediakan PHP 8.3 secara bawaan):
   ```bash
   PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
   echo "PHP_VER=${PHP_VER}"
   php -v
   ```
   *(Jika VM memakai Ubuntu 22.04 yang bawaannya PHP 8.1, tambahkan PPA `ondrej/php` dan instal `php8.3-fpm`, `php8.3-sqlite3`, `php8.3-mbstring`, `php8.3-xml`, `php8.3-curl`, `php8.3-zip`, `php8.3-bcmath`, `php8.3-cli` terlebih dahulu.)*
3. Instal Composer (jika belum tersedia):
   ```bash
   if ! command -v composer >/dev/null 2>&1; then
       sudo apt install -y composer || {
           curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
           sudo php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
           rm -f /tmp/composer-setup.php
       }
   fi
   composer --version
   ```

---

## Tahap 4: Deploy Aplikasi Laravel + SQLite (`CatatanAman`)

1. Salin kode sumber proyek **CatatanAman** ke `/opt/catatan-aman`:
   - **Jika dari repositori Git:**
     ```bash
     sudo git clone <URL_REPO_ANDA> /opt/catatan-aman
     ```
   - **Atau jika disalin dari direktori lokal/Windows via SCP** (jangan sertakan `.env`, `vendor/`, atau `database/database.sqlite` dari Windows):
     Pastikan seluruh file aplikasi berada di `/opt/catatan-aman`.
2. Pastikan direktori `/opt/catatan-aman/scripts` tersedia:
   ```bash
   sudo mkdir -p /opt/catatan-aman/scripts
   ```
3. Pasang dependensi Composer khusus produksi (lewati jika folder sudah bersih, jalankan dari user saat ini dulu sebelum ubah kepemilikan ke `appsvc`):
   ```bash
   sudo chown -R "$(whoami)":"$(whoami)" /opt/catatan-aman
   cd /opt/catatan-aman
   composer install --no-dev --optimize-autoloader --no-interaction
   ```
4. Buat berkas database SQLite kosong:
   ```bash
   touch /opt/catatan-aman/database/database.sqlite
   ```
5. Buat dan konfigurasi `/opt/catatan-aman/.env`:
   - Salin template:
     ```bash
     cp /opt/catatan-aman/.env.example /opt/catatan-aman/.env
     ```
   - **Tanya user terlebih dahulu** untuk password akun uji seeder (`SEED_ADMIN_PASSWORD` dan `SEED_USER_PASSWORD`) — atau jika user meminta dibuatkan otomatis, bangkitkan acak hanya untuk `.env` lokal dan tampilkan *sekali* secara aman tanpa menyimpan ke dokumentasi.
   - Bangkitkan `NOTE_ENCRYPTION_KEY` (256-bit) dan atur nilai `.env` untuk produksi HTTPS `https://project-1.test`:
     ```bash
     ENC_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
     sed -i "s|^APP_ENV=.*|APP_ENV=production|" /opt/catatan-aman/.env
     sed -i "s|^APP_DEBUG=.*|APP_DEBUG=false|" /opt/catatan-aman/.env
     sed -i "s|^APP_URL=.*|APP_URL=https://project-1.test|" /opt/catatan-aman/.env
     sed -i "s|^DB_CONNECTION=.*|DB_CONNECTION=sqlite|" /opt/catatan-aman/.env
     grep -q "^DB_DATABASE=" /opt/catatan-aman/.env \
       && sed -i "s|^DB_DATABASE=.*|DB_DATABASE=/opt/catatan-aman/database/database.sqlite|" /opt/catatan-aman/.env \
       || echo "DB_DATABASE=/opt/catatan-aman/database/database.sqlite" >> /opt/catatan-aman/.env
     sed -i "s|^DB_FOREIGN_KEYS=.*|DB_FOREIGN_KEYS=true|" /opt/catatan-aman/.env
     sed -i "s|^BCRYPT_ROUNDS=.*|BCRYPT_ROUNDS=12|" /opt/catatan-aman/.env
     sed -i "s|^SESSION_DRIVER=.*|SESSION_DRIVER=database|" /opt/catatan-aman/.env
     sed -i "s|^SESSION_LIFETIME=.*|SESSION_LIFETIME=30|" /opt/catatan-aman/.env
     sed -i "s|^SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=true|" /opt/catatan-aman/.env
     sed -i "s|^SESSION_HTTP_ONLY=.*|SESSION_HTTP_ONLY=true|" /opt/catatan-aman/.env
     sed -i "s|^SESSION_SAME_SITE=.*|SESSION_SAME_SITE=lax|" /opt/catatan-aman/.env
     sed -i "s|^SECURITY_DEMO_MODE=.*|SECURITY_DEMO_MODE=false|" /opt/catatan-aman/.env
     sed -i "s|^NOTE_ENCRYPTION_KEY=.*|NOTE_ENCRYPTION_KEY=${ENC_KEY}|" /opt/catatan-aman/.env
     unset ENC_KEY
     ```
   - Isi `SEED_ADMIN_PASSWORD=` dan `SEED_USER_PASSWORD=` pada `/opt/catatan-aman/.env` (gunakan PHP `preg_replace_callback` agar karakter spesial seperti `$`, `\`, `&`, atau `/` pada password tetap aman dan tidak masuk history shell):
     ```bash
     php -r '
     $env = file_get_contents("/opt/catatan-aman/.env");
     $adminPass = readline("Masukkan SEED_ADMIN_PASSWORD: ");
     $userPass  = readline("Masukkan SEED_USER_PASSWORD: ");
     $env = preg_replace_callback("/^SEED_ADMIN_PASSWORD=.*$/m", fn () => "SEED_ADMIN_PASSWORD=" . $adminPass, $env);
     $env = preg_replace_callback("/^SEED_USER_PASSWORD=.*$/m", fn () => "SEED_USER_PASSWORD=" . $userPass, $env);
     file_put_contents("/opt/catatan-aman/.env", $env);
     '
     ```
   - Lalu jalankan migrasi, seeder, dan cache konfigurasi Laravel:
     ```bash
     cd /opt/catatan-aman
     php artisan key:generate --force
     php artisan migrate --force
     php artisan db:seed --force
     php artisan config:cache
     php artisan route:cache
     php artisan view:cache
     ```
6. Konfigurasikan **PHP-FPM Pool Khusus (`appsvc`)** agar aplikasi **tidak** berjalan sebagai `root` maupun `www-data` umum:

```bash
PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
sudo tee "/etc/php/${PHP_VER}/fpm/pool.d/catatan-aman.conf" >/dev/null <<'EOF'
[catatan-aman]
user = appsvc
group = appsvc
listen = /run/php/catatan-aman.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660
pm = dynamic
pm.max_children = 5
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
EOF
sudo systemctl restart "php${PHP_VER}-fpm"
```
7. Terapkan **permission ketat (Syarat 5)** pada direktori dan berkas rahasia:
   ```bash
   sudo chown -R appsvc:www-data /opt/catatan-aman
   sudo find /opt/catatan-aman -type d -exec chmod 750 {} \;
   sudo find /opt/catatan-aman -type f -exec chmod 640 {} \;
   sudo chmod +x /opt/catatan-aman/artisan

   # Berkas & folder sensitif: hanya appsvc (group/others nol)
   sudo chown appsvc:appsvc /opt/catatan-aman/.env
   sudo chmod 600 /opt/catatan-aman/.env

   sudo chown -R appsvc:appsvc /opt/catatan-aman/database
   sudo chmod 700 /opt/catatan-aman/database
   sudo chmod 600 /opt/catatan-aman/database/database.sqlite

   sudo chown -R appsvc:appsvc /opt/catatan-aman/storage /opt/catatan-aman/bootstrap/cache
   sudo chmod -R 750 /opt/catatan-aman/storage /opt/catatan-aman/bootstrap/cache
   ```

---

## Tahap 5: Setup HTTPS Self-Signed (`https://project-1.test`) & Nginx (Syarat 4)

> **Tujuan:** Mengenkripsi lalu lintas HTTP lewat HTTPS dengan sertifikat self-signed yang valid untuk domain `project-1.test` dan IP VM, serta menutup port 80.

1. Buat sertifikat TLS self-signed dengan `subjectAltName` mencakup `project-1.test`, `localhost`, dan `<VM_IP>`:
   ```bash
   VM_IP="<GANTI_DENGAN_IP_VM>"
   sudo openssl req -x509 -newkey rsa:2048 -nodes \
     -keyout /etc/ssl/catatan/key.pem \
     -out /etc/ssl/catatan/cert.pem \
     -days 365 \
     -subj "/CN=project-1.test" \
     -addext "subjectAltName=DNS:project-1.test,DNS:localhost,IP:${VM_IP}"

   sudo chown root:root /etc/ssl/catatan/key.pem /etc/ssl/catatan/cert.pem
   sudo chmod 600 /etc/ssl/catatan/key.pem
   sudo chmod 644 /etc/ssl/catatan/cert.pem
   ```
2. Buat konfigurasi Nginx `/etc/nginx/sites-available/catatan-aman`:

```bash
sudo tee /etc/nginx/sites-available/catatan-aman >/dev/null <<'EOF'
server {
    listen 443 ssl;
    server_name project-1.test;

    root /opt/catatan-aman/public;
    index index.php;
    server_tokens off;

    ssl_certificate     /etc/ssl/catatan/cert.pem;
    ssl_certificate_key /etc/ssl/catatan/key.pem;
    ssl_protocols       TLSv1.2 TLSv1.3;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param HTTPS on;
        fastcgi_param SERVER_NAME project-1.test;
        fastcgi_pass unix:/run/php/catatan-aman.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF
```
   *(Catatan: Port `80` tidak di-listen sesuai keputusan akhir PRD, dan header `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, serta `Content-Security-Policy` sudah dikirim oleh middleware Laravel `SecurityHeaders`.)*
3. Aktifkan site Nginx, nonaktifkan `default`, uji syntax, dan restart Nginx:
   ```bash
   sudo ln -sf /etc/nginx/sites-available/catatan-aman /etc/nginx/sites-enabled/catatan-aman
   sudo rm -f /etc/nginx/sites-enabled/default
   sudo nginx -t
   sudo systemctl enable --now nginx
   sudo systemctl restart nginx
   ```
4. Verifikasi lokal dari server VM:
   ```bash
   curl -skI --resolve project-1.test:443:127.0.0.1 https://project-1.test/login | head -n 15
   ```
5. **CHECKPOINT WINDOWS:** Arahkan user menjalankan langkah mapping domain `project-1.test` di host Windows pada [docs/windows-setup.md](windows-setup.md) agar aplikasi dapat dibuka di browser Windows melalui `https://project-1.test`.

---

## Tahap 6: Hardening Server Linux (Syarat 5)

> **PERINGATAN PENGAMAN KERJA:**
> Ingatkan user untuk **membuat Snapshot VM terlebih dahulu** di VirtualBox/VMware sebelum mengubah konfigurasi SSH atau mengaktifkan firewall!

1. Pastikan akun non-root SSH (`<VM_USER>` / `admin_app`) berfungsi dan memiliki hak `sudo`.
2. Terapkan hardening SSH melalui drop-in config `/etc/ssh/sshd_config.d/99-hardening.conf`:

```bash
sudo tee /etc/ssh/sshd_config.d/99-hardening.conf >/dev/null <<'EOF'
PermitRootLogin no
MaxAuthTries 3
EOF
```
   *(Tambahkan `PasswordAuthentication no` **hanya jika** login SSH berbasis public key dari Windows sudah diuji berhasil pada Tahap 1.)*
3. Validasi konfigurasi SSH sebelum reload:
   ```bash
   sudo sshd -t
   sudo sshd -T | grep -E "permitrootlogin|maxauthtries"
   sudo systemctl reload ssh
   ```
4. Verifikasi proses aplikasi tidak berjalan sebagai `root` dan periksa layanan yang aktif:
   ```bash
   id appsvc
   ps -eo user,group,cmd | grep -E "php-fpm|nginx" | grep -v grep
   ls -la /opt/catatan-aman/.env /opt/catatan-aman/database/database.sqlite /etc/ssl/catatan/key.pem
   systemctl list-units --type=service --state=running --no-pager
   ```

---

## Tahap 7: Firewall `ufw` Default Deny & Pengambilan Bukti `nmap` (Syarat 6)

> **PENTING:** Jangan melompati urutan checkpoint di bawah agar **Screenshot 1 (`bukti-1`)** dan **Screenshot 2 (`bukti-2`)** merekam perbandingan sebelum dan sesudah secara akurat.

1. Pastikan status `ufw` saat ini masih nonaktif (`inactive`):
   ```bash
   sudo ufw status
   ```
2. **CHECKPOINT SCREENSHOT 1 — Jalankan `bukti-1` di Windows:**
   - **AI Agent berhenti sejenak** dan meminta user menjalankan perintah 1-kalimat berikut di terminal **Windows** (lihat [docs/windows-setup.md](windows-setup.md)):
     ```powershell
     bukti-1
     ```
   - Tunggu hingga user mengonfirmasi bahwa **Screenshot 1 (`nmap` sebelum firewall)** sudah berhasil diambil.
3. Setelah konfirmasi user, aktifkan `ufw` dengan kebijakan `default deny incoming` dan hanya izinkan SSH dari IP klien Windows serta port HTTPS `443`:
   ```bash
   CLIENT_IP="<GANTI_DENGAN_IP_WINDOWS>"
   sudo ufw default deny incoming
   sudo ufw default allow outgoing
   sudo ufw allow from "${CLIENT_IP}" to any port 22 proto tcp
   sudo ufw allow 443/tcp
   sudo ufw --force enable
   sudo ufw status verbose
   ```
4. **CHECKPOINT SCREENSHOT 2 — Jalankan `bukti-2` di Windows:**
   - **AI Agent menginformasikan kepada user** bahwa firewall `ufw` telah aktif dan meminta user menjalankan perintah 1-kalimat berikut di terminal **Windows**:
     ```powershell
     bukti-2
     ```
   - User mengambil **Screenshot 2 (`nmap` sesudah firewall)**.

---

## Tahap 8: Backup Terenkripsi, Uji Restore, Cron, & Perintah `bukti-3`, `bukti-4`, `bukti-5` (Syarat 7)

1. Bangkitkan passphrase acak `/root/backup.pass` (`chmod 600`):
   ```bash
   sudo sh -c 'openssl rand -base64 32 > /root/backup.pass && chmod 600 /root/backup.pass'
   ```
2. Buat skrip `/opt/catatan-aman/scripts/backup.sh`:

```bash
sudo tee /opt/catatan-aman/scripts/backup.sh >/dev/null <<'EOF'
#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/opt/catatan-aman"
DB_PATH="${APP_DIR}/database/database.sqlite"
BACKUP_DIR="/backup"
PASS_FILE="/root/backup.pass"
TGL="$(date +%F_%H%M%S)"
STAGE_DIR="$(mktemp -d "/tmp/catatan_backup_${TGL}.XXXXXX")"
TAR_PATH="/tmp/data_${TGL}.tar.gz"
ENC_PATH="${BACKUP_DIR}/data_${TGL}.tar.gz.enc"
HASH_FILE="${BACKUP_DIR}/daftar_hash.txt"

cleanup() {
    rm -rf "${STAGE_DIR}" "${TAR_PATH}"
}
trap cleanup EXIT

mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

sqlite3 "${DB_PATH}" ".backup '${STAGE_DIR}/database.sqlite'"
cp "${APP_DIR}/.env" "${STAGE_DIR}/.env"
if [[ -f /etc/ssl/catatan/cert.pem ]]; then
    cp /etc/ssl/catatan/cert.pem "${STAGE_DIR}/cert.pem"
fi

tar -czf "${TAR_PATH}" -C "${STAGE_DIR}" .
openssl enc -aes-256-cbc -pbkdf2 -salt \
    -in "${TAR_PATH}" \
    -out "${ENC_PATH}" \
    -pass "file:${PASS_FILE}"

chmod 600 "${ENC_PATH}"
sha256sum "${ENC_PATH}" >> "${HASH_FILE}"
chmod 600 "${HASH_FILE}"

echo "Backup selesai: ${ENC_PATH}"
EOF
sudo chmod 700 /opt/catatan-aman/scripts/backup.sh
```

3. Buat skrip `/opt/catatan-aman/scripts/restore.sh`:

```bash
sudo tee /opt/catatan-aman/scripts/restore.sh >/dev/null <<'EOF'
#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/opt/catatan-aman"
DB_DIR="${APP_DIR}/database"
DB_PATH="${DB_DIR}/database.sqlite"
BACKUP_DIR="/backup"
PASS_FILE="/root/backup.pass"
HASH_FILE="${BACKUP_DIR}/daftar_hash.txt"

TARGET_ENC="${1:-}"
if [[ -z "${TARGET_ENC}" ]]; then
    TARGET_ENC="$(ls -1t "${BACKUP_DIR}"/data_*.tar.gz.enc 2>/dev/null | head -n 1 || true)"
fi

if [[ -z "${TARGET_ENC}" || ! -f "${TARGET_ENC}" ]]; then
    echo "ERROR: Berkas backup terenkripsi tidak ditemukan di ${BACKUP_DIR}." >&2
    exit 1
fi

echo "Memverifikasi checksum SHA-256 untuk ${TARGET_ENC}..."
EXPECTED_LINE="$(grep -F "  ${TARGET_ENC}" "${HASH_FILE}" | tail -n 1 || true)"
if [[ -z "${EXPECTED_LINE}" ]]; then
    echo "ERROR: Entri hash untuk ${TARGET_ENC} tidak ditemukan di ${HASH_FILE}." >&2
    exit 1
fi
printf '%s\n' "${EXPECTED_LINE}" | sha256sum -c -

WORK_DIR="$(mktemp -d "/tmp/catatan_restore.XXXXXX")"
DEC_TAR="${WORK_DIR}/restore.tar.gz"
EXTRACT_DIR="${WORK_DIR}/extracted"

cleanup() {
    rm -rf "${WORK_DIR}"
}
trap cleanup EXIT

mkdir -p "${EXTRACT_DIR}"

openssl enc -d -aes-256-cbc -pbkdf2 \
    -in "${TARGET_ENC}" \
    -out "${DEC_TAR}" \
    -pass "file:${PASS_FILE}"

tar -xzf "${DEC_TAR}" -C "${EXTRACT_DIR}"

if [[ ! -f "${EXTRACT_DIR}/database.sqlite" ]]; then
    echo "ERROR: database.sqlite tidak ditemukan di dalam arsip backup." >&2
    exit 1
fi

rm -f "${DB_PATH}-wal" "${DB_PATH}-shm" "${DB_PATH}-journal"
cp "${EXTRACT_DIR}/database.sqlite" "${DB_PATH}"
chown -R appsvc:appsvc "${DB_DIR}"
chmod 700 "${DB_DIR}"
chmod 600 "${DB_PATH}"

echo "Restore berhasil dari: ${TARGET_ENC}"
EOF
sudo chmod 700 /opt/catatan-aman/scripts/restore.sh
```

4. Jadwalkan backup otomatis harian pada `cron` root (`02:00` setiap hari):

```bash
sudo sh -c '(crontab -l 2>/dev/null | grep -v "/opt/catatan-aman/scripts/backup.sh"; echo "0 2 * * * /opt/catatan-aman/scripts/backup.sh >> /var/log/catatan-backup.log 2>&1") | crontab -'
sudo crontab -l
```

5. Pasang **3 perintah screenshot 1-kalimat** di `/usr/local/bin/` agar user cukup mengetik `bukti-3`, `bukti-4`, atau `bukti-5`:

```bash
sudo tee /usr/local/bin/bukti-3 >/dev/null <<'EOF'
#!/usr/bin/env bash
set -euo pipefail

sudo -v
clear

echo "============================================================"
echo " BUKTI-3: DATA SEBELUM DIHAPUS & BACKUP TERENKRIPSI"
echo "============================================================"
whoami; date
echo ""

cd /tmp
sudo -u appsvc php -r '
require "/opt/catatan-aman/vendor/autoload.php";
$app = require "/opt/catatan-aman/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$user = App\Models\User::where("username", "user_a")->firstOrFail();
$enc = $app->make(App\Services\NoteEncryptionService::class);
$user->notes()->updateOrCreate(
    ["title" => "[UJI_RESTORE] Catatan Uji Backup"],
    ["content_enc" => $enc->encrypt("Data uji untuk pembuktian backup dan restore AES-256-GCM.")]
);
'

echo "[1] Jumlah baris & daftar catatan SEBELUM dihapus:"
sudo -u appsvc sqlite3 /opt/catatan-aman/database/database.sqlite \
    "SELECT COUNT(*) AS total_catatan FROM notes;"
sudo -u appsvc sqlite3 -header -column /opt/catatan-aman/database/database.sqlite \
    "SELECT n.id, u.username AS pemilik, n.title AS judul FROM notes n JOIN users u ON u.id = n.owner_id ORDER BY n.id;"

echo ""
echo "[2] Menjalankan backup terenkripsi (AES-256-CBC + SHA-256):"
sudo /opt/catatan-aman/scripts/backup.sh

echo ""
echo "[3] Berkas backup & checksum SHA-256:"
sudo ls -lh /backup/
sudo tail -n 3 /backup/daftar_hash.txt
EOF

sudo tee /usr/local/bin/bukti-4 >/dev/null <<'EOF'
#!/usr/bin/env bash
set -euo pipefail

sudo -v
clear

echo "============================================================"
echo " BUKTI-4: HAPUS DATA UJI DARI SQLITE (SETELAH DIHAPUS)"
echo "============================================================"
whoami; date
echo ""

cd /tmp
echo "[1] Menghapus catatan uji '[UJI_RESTORE] Catatan Uji Backup'..."
sudo -u appsvc sqlite3 /opt/catatan-aman/database/database.sqlite \
    "DELETE FROM notes WHERE title = '[UJI_RESTORE] Catatan Uji Backup';"

echo ""
echo "[2] Jumlah baris & daftar catatan SETELAH dihapus:"
sudo -u appsvc sqlite3 /opt/catatan-aman/database/database.sqlite \
    "SELECT COUNT(*) AS total_catatan FROM notes;"
sudo -u appsvc sqlite3 -header -column /opt/catatan-aman/database/database.sqlite \
    "SELECT n.id, u.username AS pemilik, n.title AS judul FROM notes n JOIN users u ON u.id = n.owner_id ORDER BY n.id;"
EOF

sudo tee /usr/local/bin/bukti-5 >/dev/null <<'EOF'
#!/usr/bin/env bash
set -euo pipefail

sudo -v
clear

echo "============================================================"
echo " BUKTI-5: RESTORE DATA DARI BACKUP TERENKRIPSI & VERIFIKASI"
echo "============================================================"
whoami; date
echo ""

cd /tmp
echo "[1] Menjalankan restore backup terbaru + ukur durasi:"
time sudo /opt/catatan-aman/scripts/restore.sh

echo ""
echo "[2] Jumlah baris & daftar catatan SETELAH restore:"
sudo -u appsvc sqlite3 /opt/catatan-aman/database/database.sqlite \
    "SELECT COUNT(*) AS total_catatan FROM notes;"
sudo -u appsvc sqlite3 -header -column /opt/catatan-aman/database/database.sqlite \
    "SELECT n.id, u.username AS pemilik, n.title AS judul FROM notes n JOIN users u ON u.id = n.owner_id ORDER BY n.id;"
EOF

sudo chmod 755 /usr/local/bin/bukti-3 /usr/local/bin/bukti-4 /usr/local/bin/bukti-5
```
6. **Uji fungsional perintah screenshot (`bukti-3` → `bukti-4` → `bukti-5`)** dan simpan salinan backup keluar server (ke host Windows via `scp`, lihat bagian akhir [docs/windows-setup.md](windows-setup.md)) agar memenuhi syarat salinan backup di lokasi berbeda dari server.

---

## Tahap 9: Penutup & Instruksi ke User Setelah Setup Selesai

Setelah Tahap 0–8 selesai seluruhnya, AI Agent **wajib melaporkan ringkasan berikut ke user**:
1. URL aplikasi aktif: `https://project-1.test` (pastikan langkah di [docs/windows-setup.md](windows-setup.md) sudah dijalankan).
2. Status layanan: `nginx`, `php-fpm`, `ssh`, `ufw` (default deny, hanya port 22 dari IP Windows & port 443).
3. Cara mengambil 5 screenshot secara berurutan hanya dengan mengetik 1 kalimat:
   - Di terminal **Windows**: `bukti-1` *(sebelum UFW)* dan `bukti-2` *(sesudah UFW)*
   - Di terminal **Linux VM**: `bukti-3` *(backup data & sebelum dihapus)*, `bukti-4` *(hapus data)*, dan `bukti-5` *(restore data & verifikasi)*
4. Ingatkan untuk memindahkan salinan file `/backup/data_*.tar.gz.enc` ke host Windows (`scp`) agar backup tersimpan di luar server VM.
