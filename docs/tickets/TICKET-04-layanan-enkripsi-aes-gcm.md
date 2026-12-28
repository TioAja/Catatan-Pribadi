# TICKET-04: Layanan Enkripsi Catatan AES-256-GCM

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-01` dan `TICKET-03` sudah berstatus `Done`, lalu ubah status `TICKET-04` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Membangun `NoteEncryptionService` untuk mengenkripsi dan mendekripsi isi catatan menggunakan **AES-256-GCM** dengan kunci 256-bit dari `.env` dan nonce 12-byte acak pada setiap enkripsi, serta melengkapi seeder catatan contoh terenkripsi.

## Dependensi
- `TICKET-01`
- `TICKET-03`

## Detail Tugas
1. **Konfigurasi Kunci Enkripsi:**
   - Pastikan `config/catatan.php` (atau `config/services.php`) membaca `NOTE_ENCRYPTION_KEY` dari `.env`.
   - Validasi panjang kunci adalah tepat 32 byte (256 bit, misalnya format `hex:` 64 karakter hex atau `base64:` yang didekode menjadi 32 byte). Lemparkan exception yang jelas jika kunci belum diset atau panjangnya tidak valid.
2. **Buat `app/Services/NoteEncryptionService.php`:**
   - Method `encrypt(string $plaintext): string`:
     - Bangkitkan `nonce` acak 12 byte (`random_bytes(12)`).
     - Enkripsi menggunakan `openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag, '', 16)`.
     - Gabungkan `nonce (12 byte) . tag (16 byte) . ciphertext`, lalu kembalikan (atau encode Base64 jika kolom `content_enc` bertipe TEXT agar aman di SQLite UTF-8; pastikan format konsisten dan terdokumentasi).
   - Method `decrypt(string $payload): string`:
     - Ekstrak `nonce` (12 byte), `tag` (16 byte), dan `ciphertext`.
     - Dekripsi dengan `openssl_decrypt(..., 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag)`.
     - Lemparkan exception jika autentikasi GCM gagal (data rusak/dimodifikasi).
3. **Tambahkan Seeder Catatan Terenkripsi:**
   - Perbarui `DatabaseSeeder` (atau buat `NoteSeeder`) agar membuat minimal 3–4 catatan fiktif untuk `admin_demo`, `user_a`, dan `user_b` yang dienkripsi menggunakan `NoteEncryptionService`.
4. **Unit Test Enkripsi:**
   - Buat `tests/Unit/NoteEncryptionServiceTest.php` yang menguji:
     - Enkripsi dan dekripsi mengembalikan teks asli secara persis.
     - Dua kali enkripsi plaintext yang sama menghasilkan payload berbeda (nonce 12-byte unik).
     - Modifikasi 1 byte pada ciphertext/tag menyebabkan dekripsi gagal.

## File/Komponen Terkait
- `config/catatan.php`
- `app/Services/NoteEncryptionService.php`
- `database/seeders/DatabaseSeeder.php`
- `tests/Unit/NoteEncryptionServiceTest.php`

## Checklist Penyelesaian
- [x] `NoteEncryptionService` menggunakan algoritma `aes-256-gcm` dengan kunci 256-bit dari konfigurasi `.env`.
- [x] Setiap enkripsi menghasilkan nonce 12-byte acak baru.
- [x] Dekripsi memverifikasi auth tag 16-byte GCM dan menolak payload yang dimanipulasi.
- [x] Seeder menghasilkan catatan fiktif dengan `content_enc` terenkripsi di SQLite (tidak ada plaintext di DB).
- [x] Unit test `NoteEncryptionServiceTest` seluruhnya lulus lewat `php artisan test`.
- [x] Status `TICKET-04` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
