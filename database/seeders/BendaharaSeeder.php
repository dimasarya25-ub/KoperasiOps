<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class BendaharaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = env('BENDAHARA_PASSWORD');

        if (empty($password)) {
            throw new RuntimeException(
                'Gagal menjalankan seeder: Variabel lingkungan BENDAHARA_PASSWORD wajib diisi pada file .env untuk keamanan akun bendahara.'
            );
        }

        $email = env('BENDAHARA_EMAIL', 'bendahara@koperasiops.local');
        $name = env('BENDAHARA_NAME', 'Bendahara Koperasi');

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );
    }
}
