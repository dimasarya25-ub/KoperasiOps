<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\BendaharaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test seeder bendahara gagal jika BENDAHARA_PASSWORD kosong.
     */
    public function test_bendahara_seeder_throws_exception_if_password_empty(): void
    {
        $backupEnv = $_ENV['BENDAHARA_PASSWORD'] ?? null;
        $backupServer = $_SERVER['BENDAHARA_PASSWORD'] ?? null;

        unset($_ENV['BENDAHARA_PASSWORD'], $_SERVER['BENDAHARA_PASSWORD']);
        putenv('BENDAHARA_PASSWORD');

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('BENDAHARA_PASSWORD wajib diisi');

            $this->seed(BendaharaSeeder::class);
        } finally {
            if ($backupEnv !== null) {
                $_ENV['BENDAHARA_PASSWORD'] = $backupEnv;
            }
            if ($backupServer !== null) {
                $_SERVER['BENDAHARA_PASSWORD'] = $backupServer;
            }
        }
    }

    /**
     * Test seeder bendahara dapat dijalankan dan membuat akun jika password tersedia.
     */
    public function test_bendahara_seeder_creates_account(): void
    {
        $backupEnv = $_ENV['BENDAHARA_PASSWORD'] ?? null;
        $backupServer = $_SERVER['BENDAHARA_PASSWORD'] ?? null;

        $_ENV['BENDAHARA_PASSWORD'] = 'TestSecretPass123!';
        $_SERVER['BENDAHARA_PASSWORD'] = 'TestSecretPass123!';
        putenv('BENDAHARA_PASSWORD=TestSecretPass123!');

        try {
            $this->seed(BendaharaSeeder::class);

            $this->assertDatabaseHas('users', [
                'email' => env('BENDAHARA_EMAIL', 'bendahara@koperasiops.local'),
            ]);
        } finally {
            if ($backupEnv !== null) {
                $_ENV['BENDAHARA_PASSWORD'] = $backupEnv;
            } else {
                unset($_ENV['BENDAHARA_PASSWORD']);
            }
            if ($backupServer !== null) {
                $_SERVER['BENDAHARA_PASSWORD'] = $backupServer;
            } else {
                unset($_SERVER['BENDAHARA_PASSWORD']);
            }
        }
    }

    /**
     * Test form login dapat dirender dengan sukses.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk ke Sistem');
        $response->assertSee('KoperasiOps');
    }

    /**
     * Test bendahara dapat login dengan kredensial yang valid.
     */
    public function test_bendahara_can_authenticate_using_login_screen(): void
    {
        $user = User::factory()->create([
            'email' => 'bendahara@test.local',
            'password' => Hash::make('SecretPass123!'),
        ]);

        $response = $this->post('/login', [
            'email' => 'bendahara@test.local',
            'password' => 'SecretPass123!',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    /**
     * Test login ditolak jika password salah.
     */
    public function test_bendahara_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'bendahara@test.local',
            'password' => Hash::make('SecretPass123!'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'bendahara@test.local',
            'password' => 'WrongPassword',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }

    /**
     * Test tamu yang belum login ditolak mengakses dashboard dan dialihkan ke login.
     */
    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    /**
     * Test bendahara yang sudah terautentikasi dapat mengakses dashboard.
     */
    public function test_authenticated_bendahara_can_access_dashboard(): void
    {
        $user = User::factory()->create([
            'name' => 'Bendahara Utama',
            'email' => 'bendahara@test.local',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Operasional');
        $response->assertSee('Bendahara Utama');
        $response->assertSee('Aksi Cepat Operasional');
    }

    /**
     * Test bendahara yang sudah login dialihkan ke dashboard jika membuka /login.
     */
    public function test_authenticated_bendahara_visiting_login_redirects_to_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect(route('dashboard'));
    }

    /**
     * Test bendahara dapat logout dan mengakhiri sesi.
     */
    public function test_bendahara_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }
}
