<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_refuses_to_run_without_admin_password(): void
    {
        config(['app.admin.email' => 'admin@example.com', 'app.admin.password' => null]);

        $this->expectException(RuntimeException::class);

        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_refuses_short_admin_password(): void
    {
        config(['app.admin.email' => 'admin@example.com', 'app.admin.password' => 'password']);

        $this->expectException(RuntimeException::class);

        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_creates_admin_with_given_password(): void
    {
        config(['app.admin.email' => 'admin@example.com', 'app.admin.password' => 'sebuah-password-acak-panjang']);

        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('sebuah-password-acak-panjang', $admin->password));
        $this->assertFalse(Hash::check('password', $admin->password));
    }
}
