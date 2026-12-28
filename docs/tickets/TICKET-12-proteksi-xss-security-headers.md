# TICKET-12: Proteksi XSS Menyeluruh & Middleware Security Headers

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-09`, `TICKET-10`, dan `TICKET-11` sudah berstatus `Done`, lalu ubah status `TICKET-12` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Melakukan audit dan penguatan proteksi XSS di seluruh template Blade serta memasang middleware HTTP Security Headers secara global pada aplikasi web Laravel.

## Dependensi
- `TICKET-09`
- `TICKET-10`
- `TICKET-11`

## Detail Tugas
1. **Buat Middleware `app/Http/Middleware/SecurityHeaders.php`:**
   - Tambahkan header keamanan pada setiap HTTP response:
     - `X-Content-Type-Options: nosniff`
     - `X-Frame-Options: DENY`
     - `Referrer-Policy: strict-origin-when-cross-origin`
     - `Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'`
   - Daftarkan middleware `SecurityHeaders` sebagai global/web middleware di `bootstrap/app.php`.
2. **Audit Seluruh Blade Templates (`resources/views/`):**
   - Pastikan **tidak ada** penggunaan `{!! ... !!}` pada data dinamis/input user (`title`, `content`, `username`, query `q`, error messages).
   - Verifikasi secara khusus 5 titik tampilan data bebas:
     1. Daftar catatan (`notes/index.blade.php`)
     2. Detail catatan (`notes/show.blade.php`)
     3. Hasil pencarian & input query (`notes/search.blade.php`)
     4. Nilai awal form ubah catatan (`notes/edit.blade.php`)
     5. Halaman admin (`admin/users.blade.php` & `admin/notes.blade.php`)
3. **Verifikasi CSP & Tampilan Lokal:**
   - Pastikan CSS lokal (`/css/app.css`) tetap dimuat sempurna tanpa pelanggaran CSP di browser (tidak ada inline `<script>` atau `<style>` yang diblokir CSP).

## File/Komponen Terkait
- `app/Http/Middleware/SecurityHeaders.php`
- `bootstrap/app.php`
- `resources/views/**/*.blade.php`

## Checklist Penyelesaian
- [x] Middleware `SecurityHeaders` aktif dan mengirim `X-Content-Type-Options`, `X-Frame-Options`, `Content-Security-Policy`, dan `Referrer-Policy`.
- [x] Tidak ditemukan `{!! ... !!}` pada seluruh `resources/views/` untuk data masukan pengguna.
- [x] Payload `<script>alert('XSS')</script>` pada judul maupun isi catatan tampil sebagai teks biasa di semua halaman.
- [x] Aplikasi berjalan bersih tanpa error CSP untuk asset CSS lokal.
- [x] Status `TICKET-12` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
