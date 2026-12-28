# Panduan Setup Klien Windows (`https://project-1.test` & Nmap `bukti-1` / `bukti-2`)

Dokumen ini khusus untuk konfigurasi **host/laptop Windows** sebagai klien uji terhadap VM server Ubuntu **CatatanAman**.
Untuk panduan setup dan deployment di sisi server Linux, lihat dokumen terpisah di [docs/linux-setup.md](linux-setup.md).

---

## Ringkasan Tugas di Windows

1. Memetakan domain lokal `project-1.test` ke IP VM Ubuntu di file `hosts` Windows agar aplikasi dapat diakses lewat `https://project-1.test`.
2. Menguji akses HTTPS self-signed dan memeriksa cookie sesi di browser.
3. Menginstal `nmap` untuk pemindaian port jaringan lab (hanya ke IP VM milik sendiri).
4. Memasang 2 perintah 1-kalimat (`bukti-1` dan `bukti-2`) agar pengambilan screenshot `nmap` sebelum dan sesudah firewall `ufw` cukup dengan mengetik satu kata.
5. Menyalin arsip backup terenkripsi keluar dari VM server ke folder lokal Windows via `scp`.

---

## Langkah 1: Pastikan Koneksi Jaringan Windows ke VM Ubuntu

1. Buka **PowerShell** di Windows, lalu cek IP adapter VirtualBox/VMware (misalnya subnet `192.168.56.x`):
   ```powershell
   ipconfig
   ```
   - Catat IP Windows Anda (`<CLIENT_IP>`, misalnya `192.168.56.1`) — IP inilah yang dipakai di aturan `ufw allow from <CLIENT_IP> to any port 22` pada server Linux.
   - Catat IP VM Ubuntu Anda (`<VM_IP>`, misalnya `192.168.56.10`).
2. Uji konektivitas dasar dan koneksi SSH ke VM:
   ```powershell
   Test-Connection -ComputerName <VM_IP> -Count 2
   ssh <VM_USER>@<VM_IP>
   ```

---

## Langkah 2: Setup Domain `https://project-1.test` di File `hosts` Windows

> **Wajib:** Buka PowerShell menggunakan **Run as Administrator** karena file `hosts` Windows dilindungi sistem.

1. Jalankan script berikut di PowerShell Administrator (ganti `<VM_IP>` dengan IP VM Ubuntu Anda, mis. `192.168.56.10`):
   ```powershell
   $VmIp = "<VM_IP>"
   $Domain = "project-1.test"
   $HostsPath = "$env:SystemRoot\System32\drivers\etc\hosts"

   Copy-Item $HostsPath "$HostsPath.bak" -Force

   $lines = Get-Content $HostsPath | Where-Object { $_ -notmatch "\s+$([regex]::Escape($Domain))(\s|$)" }
   $lines += "$VmIp`t$Domain"
   Set-Content -Path $HostsPath -Value $lines -Encoding Ascii

   ipconfig /flushdns
   Resolve-DnsName $Domain
   ```
2. Pastikan `Resolve-DnsName project-1.test` mengembalikan `<VM_IP>`.

---

## Langkah 3: Verifikasi `https://project-1.test` di Browser (Syarat 4 & 10)

1. Buka browser (Edge/Chrome) dan akses:
   ```text
   https://project-1.test
   ```
2. **Peringatan Sertifikat Self-Signed (Bahan Bukti Syarat 4):**
   - Browser akan menampilkan peringatan keamanan (`NET::ERR_CERT_AUTHORITY_INVALID` / *Your connection isn't private*) karena sertifikat dibuat sendiri (self-signed), bukan diterbitkan oleh CA publik tepercaya.
   - Untuk mengambil bukti sertifikat: klik ikon gembok/peringatan di bilah alamat → **Certificate is not valid / Certificate details**, lalu screenshot penerbit (`CN=project-1.test`), masa berlaku, dan algoritma (`RSA 2048` / `SHA-256`).
   - Klik **Advanced → Continue to project-1.test (unsafe)** untuk masuk ke aplikasi.
3. **Verifikasi Flag Cookie Sesi (Bahan Bukti Syarat 10):**
   - Login ke aplikasi, lalu tekan `F12` → tab **Application** (Chrome/Edge) atau **Storage** (Firefox) → **Cookies** → `https://project-1.test`.
   - Pastikan cookie sesi (`catatanaman-session`) memiliki atribut **`HttpOnly` = ✓**, **`Secure` = ✓**, dan **`SameSite` = `Lax`**.
4. *(Opsional)* Jika Anda ingin menyalin **sertifikat publik** (`cert.pem` saja, **bukan** `key.pem`) ke Windows untuk inspeksi lokal:
   ```powershell
   New-Item -ItemType Directory -Path "C:\catatan-bukti" -Force | Out-Null
   scp <VM_USER>@<VM_IP>:/etc/ssl/catatan/cert.pem C:\catatan-bukti\cert.pem
   ```

---

## Langkah 4: Instalasi `nmap` di Windows

1. Instal Nmap melalui `winget` (atau unduh installer resmi dari situs `nmap.org`):
   ```powershell
   winget install -e --id Insecure.Nmap
   ```
2. Refresh `PATH` pada sesi PowerShell saat ini (atau buka terminal baru) lalu cek versi:
   ```powershell
   $env:Path = [System.Environment]::GetEnvironmentVariable("Path","Machine") + ";" + [System.Environment]::GetEnvironmentVariable("Path","User")
   nmap --version
   ```

---

## Langkah 5: Setup Perintah 1-Kalimat `bukti-1` & `bukti-2` di Windows

Agar Anda cukup mengetik `bukti-1` (sebelum firewall `ufw` aktif) dan `bukti-2` (sesudah firewall `ufw` aktif) di PowerShell atau CMD:

1. Jalankan script berikut di PowerShell (ganti `<VM_IP>` dengan IP VM Ubuntu Anda, misalnya `192.168.56.10`):

```powershell
$VmIp = "<VM_IP>"
$BinDir = "C:\catatan-bukti\bin"
New-Item -ItemType Directory -Path $BinDir -Force | Out-Null

@"
@echo off
cls
echo ============================================================
echo  BUKTI-1: NMAP SEBELUM FIREWALL (UFW NONAKTIF)
echo ============================================================
whoami
powershell -NoProfile -Command "Get-Date -Format 'yyyy-MM-dd HH:mm:ss zzz'"
echo.
echo ^> nmap -sV $VmIp
set "NMAP_BIN=nmap"
where nmap >nul 2>&1
if errorlevel 1 if exist "C:\Program Files (x86)\Nmap\nmap.exe" set "NMAP_BIN=C:\Program Files (x86)\Nmap\nmap.exe"
if errorlevel 1 if exist "C:\Program Files\Nmap\nmap.exe" set "NMAP_BIN=C:\Program Files\Nmap\nmap.exe"
"%NMAP_BIN%" -sV $VmIp
"@ | Set-Content -Path "$BinDir\bukti-1.cmd" -Encoding Ascii

@"
@echo off
cls
echo ============================================================
echo  BUKTI-2: NMAP SESUDAH FIREWALL (UFW DEFAULT DENY AKTIF)
echo ============================================================
whoami
powershell -NoProfile -Command "Get-Date -Format 'yyyy-MM-dd HH:mm:ss zzz'"
echo.
echo ^> nmap -sV $VmIp
set "NMAP_BIN=nmap"
where nmap >nul 2>&1
if errorlevel 1 if exist "C:\Program Files (x86)\Nmap\nmap.exe" set "NMAP_BIN=C:\Program Files (x86)\Nmap\nmap.exe"
if errorlevel 1 if exist "C:\Program Files\Nmap\nmap.exe" set "NMAP_BIN=C:\Program Files\Nmap\nmap.exe"
"%NMAP_BIN%" -sV $VmIp
"@ | Set-Content -Path "$BinDir\bukti-2.cmd" -Encoding Ascii

$CurrentUserPath = [Environment]::GetEnvironmentVariable("Path", "User")
if ($CurrentUserPath -notlike "*$BinDir*") {
    $NewPath = if ([string]::IsNullOrWhiteSpace($CurrentUserPath)) { $BinDir } else { "$CurrentUserPath;$BinDir" }
    [Environment]::SetEnvironmentVariable("Path", $NewPath, "User")
}
$env:Path += ";$BinDir"
```
2. **Cara pakai (1 kalimat langsung tampil hasil):**
   - **Sebelum** `ufw` diaktifkan di Linux (Tahap 7 di [docs/linux-setup.md](linux-setup.md)), buka PowerShell/CMD baru dan ketik:
     ```powershell
     bukti-1
     ```
     Ambil **Screenshot 1** (`nmap` sebelum firewall).
   - **Sesudah** `ufw` diaktifkan di Linux, ketik:
     ```powershell
     bukti-2
     ```
     Ambil **Screenshot 2** (`nmap` sesudah firewall — hanya port `22/tcp` dari IP Anda dan `443/tcp` yang terbuka).

---

## Langkah 6: Salin Backup Terenkripsi ke Windows (Off-Server Copy — Syarat 7)

Sesuai Syarat 7, salinan backup terenkripsi harus disimpan di **lokasi berbeda** dari server VM (misalnya ke folder `C:\catatan-backup` di Windows):

1. Setelah `bukti-3` dijalankan di Linux VM, salin berkas `.tar.gz.enc` dan `daftar_hash.txt` dari Linux ke Windows (gunakan `sudo` sementara di Linux atau salin dari `/backup` oleh akun berhak):
   - Di **Linux VM**, salin sementara salinan yang hanya berisi file terenkripsi ke folder transfer user SSH (tanpa pernah menyalin `/root/backup.pass`!):
     ```bash
     sudo cp /backup/data_*.tar.gz.enc /backup/daftar_hash.txt /tmp/
     sudo chown "$(whoami)":"$(whoami)" /tmp/data_*.tar.gz.enc /tmp/daftar_hash.txt
     ```
   - Lalu di **Windows PowerShell**:
     ```powershell
     New-Item -ItemType Directory -Path "C:\catatan-backup" -Force | Out-Null
     scp <VM_USER>@<VM_IP>:/tmp/data_*.tar.gz.enc C:\catatan-backup\
     scp <VM_USER>@<VM_IP>:/tmp/daftar_hash.txt C:\catatan-backup\
     ```
   - Hapus file transfer sementara di Linux `/tmp/`:
     ```bash
     rm -f /tmp/data_*.tar.gz.enc /tmp/daftar_hash.txt
     ```
   - Verifikasi hash SHA-256 di Windows:
     ```powershell
     Get-FileHash C:\catatan-backup\data_*.tar.gz.enc -Algorithm SHA256
     Get-Content C:\catatan-backup\daftar_hash.txt
     ```
