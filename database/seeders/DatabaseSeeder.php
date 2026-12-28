<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\NoteEncryptionService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with demo accounts and encrypted sample notes.
     */
    public function run(): void
    {
        $adminPassword = (string) config('catatan.seed_admin_password', '');
        $userPassword = (string) config('catatan.seed_user_password', '');

        if ($adminPassword === '' || $userPassword === '') {
            throw new RuntimeException(
                'SEED_ADMIN_PASSWORD dan SEED_USER_PASSWORD harus diisi di file .env sebelum menjalankan seeder.'
            );
        }

        $admin = $this->upsertUser('admin_demo', $adminPassword, 'admin');
        $userA = $this->upsertUser('user_a', $userPassword, 'user');
        $userB = $this->upsertUser('user_b', $userPassword, 'user');

        $encryption = app(NoteEncryptionService::class);

        $this->seedSampleNotes($encryption, [
            [
                'owner' => $admin,
                'title' => 'Checklist Audit Sistem',
                'content' => 'Verifikasi hash bcrypt cost 12, enkripsi AES-256-GCM, dan pembatasan akses admin.',
            ],
            [
                'owner' => $userA,
                'title' => 'Catatan Kuliah Keamanan',
                'content' => 'Ringkasan materi: jangan menaruh informasi rahasia pada judul catatan karena judul dipakai untuk pencarian.',
            ],
            [
                'owner' => $userA,
                'title' => 'Daftar Belanja Mingguan',
                'content' => 'Kopi bubuk, teh hijau, roti gandum, dan buah segar.',
            ],
            [
                'owner' => $userB,
                'title' => 'Agenda Proyek Pribadi',
                'content' => 'Dokumen rahasia milik user_b untuk skenario pengujian otorisasi IDOR.',
            ],
        ]);
    }

    /**
     * Create or update a seeded user account idempotently without exposing role to mass assignment.
     */
    private function upsertUser(string $username, string $plainPassword, string $role): User
    {
        $user = User::firstOrNew(['username' => $username]);
        $user->password = Hash::make($plainPassword);
        $user->role = $role;
        $user->save();

        return $user;
    }

    /**
     * Seed sample encrypted notes idempotently per owner and title.
     *
     * @param  array<int, array{owner: User, title: string, content: string}>  $samples
     */
    private function seedSampleNotes(NoteEncryptionService $encryption, array $samples): void
    {
        foreach ($samples as $sample) {
            $sample['owner']->notes()->firstOrCreate(
                ['title' => $sample['title']],
                ['content_enc' => $encryption->encrypt($sample['content'])]
            );
        }
    }
}
