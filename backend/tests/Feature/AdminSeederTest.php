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

    protected function tearDown(): void
    {
        putenv('ADMIN_EMAIL');
        putenv('ADMIN_PASSWORD');

        parent::tearDown();
    }

    public function test_seeder_refuses_to_run_without_admin_password(): void
    {
        putenv('ADMIN_EMAIL=admin@example.com');
        putenv('ADMIN_PASSWORD');

        $this->expectException(RuntimeException::class);

        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_refuses_short_admin_password(): void
    {
        putenv('ADMIN_EMAIL=admin@example.com');
        putenv('ADMIN_PASSWORD=password');

        $this->expectException(RuntimeException::class);

        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_creates_admin_with_given_password(): void
    {
        putenv('ADMIN_EMAIL=admin@example.com');
        putenv('ADMIN_PASSWORD=sebuah-password-acak-panjang');

        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('sebuah-password-acak-panjang', $admin->password));
        $this->assertFalse(Hash::check('password', $admin->password));
    }
}
