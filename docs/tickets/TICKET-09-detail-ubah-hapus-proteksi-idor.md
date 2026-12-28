# TICKET-09: Detail, Ubah, Hapus Catatan & Proteksi IDOR (NotePolicy)

## Prasyarat Agent
- Wajib membaca `docs/PRD.md`, `AGENTS.md`, dan `docs/PROGRESS.md` sebelum mulai bekerja.
- Pastikan `TICKET-08` sudah berstatus `Done`, lalu ubah status `TICKET-09` menjadi `In Progress` di `docs/PROGRESS.md`.

## Tujuan
Mengimplementasikan endpoint dan tampilan detail, edit, dan hapus catatan serta menerapkan `NotePolicy` di server pada setiap aksi untuk mencegah **IDOR (Insecure Direct Object Reference)**.

## Dependensi
- `TICKET-08`

## Detail Tugas
1. **Buat Policy `app/Policies/NotePolicy.php`:**
   - Daftarkan `NotePolicy` untuk model `Note` (otomatis terdeteksi Laravel atau daftarkan di `AppServiceProvider`).
   - Method `view(User $user, Note $note): bool`: return `$note->owner_id === $user->id || $user->isAdmin();`.
   - Method `update(User $user, Note $note): bool`: return `$note->owner_id === $user->id || $user->isAdmin();`.
   - Method `delete(User $user, Note $note): bool`: return `$note->owner_id === $user->id || $user->isAdmin();`.
2. **Lengkapi `NoteController`:**
   - `show(Note $note)`:
     - Jalankan `$this->authorize('view', $note)` (atau `Gate::authorize('view', $note)`).
     - Dekripsi `$note->content_enc` menggunakan `NoteEncryptionService` dan kirim ke view `notes.show`.
   - `edit(Note $note)`:
     - Otorisasi `update`, dekripsi isi catatan untuk nilai awal form edit `notes.edit`.
   - `update(Request $request, Note $note)`:
     - Otorisasi `update`, validasi `title` & `content`, enkripsi ulang `content` dengan **nonce baru**, lalu simpan perubahan.
   - `destroy(Note $note)`:
     - Otorisasi `delete`, hapus catatan dari SQLite, redirect ke `/notes`.
3. **Buat Views Blade:**
   - `resources/views/notes/show.blade.php`: tampilkan judul, pemilik, waktu, dan isi catatan terdekripsi (`{{ $decryptedContent }}`).
   - `resources/views/notes/edit.blade.php`: form edit dengan `@csrf`, menampilkan `old('title', $note->title)` dan `old('content', $decryptedContent)` menggunakan `{{ }}`.
4. **Daftarkan Rute (`routes/web.php`):**
   - `GET /notes/{note}` (`notes.show`)
   - `GET /notes/{note}/edit` (`notes.edit`)
   - `POST /notes/{note}/edit` atau `PUT /notes/{note}` (`notes.update`)
   - `POST /notes/{note}/delete` atau `DELETE /notes/{note}` (`notes.destroy`)

## File/Komponen Terkait
- `app/Policies/NotePolicy.php`
- `app/Http/Controllers/NoteController.php`
- `resources/views/notes/show.blade.php`
- `resources/views/notes/edit.blade.php`
- `routes/web.php`

## Checklist Penyelesaian
- [x] `NotePolicy` memvalidasi kepemilikan (`owner_id === user->id` atau `admin`) pada `view`, `update`, dan `delete`.
- [x] Akses ke `/notes/{id}`, edit, atau delete milik pengguna lain mengembalikan HTTP `403 Forbidden`.
- [x] Mengubah catatan menghasilkan `content_enc` baru dengan nonce 12-byte baru.
- [x] Penghapusan catatan hanya bisa dilakukan via `POST`/`DELETE` dengan `@csrf`.
- [x] Status `TICKET-09` diperbarui menjadi `Done` di `docs/PROGRESS.md`.
