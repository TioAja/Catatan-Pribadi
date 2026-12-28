# TICKET-10: Fitur Pencarian Catatan (Aman dari SQL Injection)

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-08` sudah berstatus `Done`, lalu ubah status `TICKET-10` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Mengimplementasikan fitur pencarian catatan berdasarkan judul (`GET /search?q=`) menggunakan **parameterized query** agar aman dari **SQL Injection** dan tetap menghormati batasan kepemilikan data.

## Dependensi
- `TICKET-08`

## Detail Tugas
1. **Buat `app/Http/Controllers/SearchController.php`:**
   - Validasi opsional parameter `q` (nullable, string, max 100).
   - Escape karakter wildcard SQL `LIKE` (`%`, `_`, `\`) bila diperlukan agar pencarian literal akurat, lalu gunakan **parameterized query** melalui Eloquent / Query Builder:
     ```php
     $query = Note::query()->with('owner');
     if (! auth()->user()->isAdmin()) {
         $query->where('owner_id', auth()->id());
     }
     if ($searchTerm !== '') {
         $query->where('title', 'LIKE', '%' . $escapedTerm . '%');
     }
     ```
   - **Dilarang keras** menggabungkan `$q` langsung ke string SQL mentah (`DB::select("... $q ...")` atau `whereRaw`).
2. **Buat View Hasil Pencarian (`resources/views/notes/search.blade.php`):**
   - Tampilkan kotak pencarian berisi query terakhir (`value="{{ $q }}"`) dan daftar hasil pencarian.
   - Pastikan nilai `$q` dan semua hasil (`$note->title`) ditampilkan dengan `{{ }}` agar aman dari Reflected/Stored XSS.
3. **Daftarkan Rute:**
   - `GET /search` (`notes.search`) di bawah middleware `auth`.

## File/Komponen Terkait
- `app/Http/Controllers/SearchController.php`
- `resources/views/notes/search.blade.php`
- `routes/web.php`

## Checklist Penyelesaian
- [x] Pencarian hanya mencari berdasarkan kolom `title` dari SQLite.
- [x] Pengguna `user` hanya mendapatkan hasil dari catatan miliknya sendiri; `admin` dapat mencari di semua catatan.
- [x] Query menggunakan Eloquent/Query Builder parameter binding (zero string concatenation SQL).
- [x] Payload SQL Injection seperti `' OR 1=1 --` atau `' UNION SELECT ... --` diperlakukan sebagai teks biasa tanpa membocorkan data.
- [x] Nilai pencarian `$q` yang ditampilkan kembali ke halaman di-escape otomatis (`{{ $q }}`).
- [x] Status `TICKET-10` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
