<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_blocked_with_429_after_five_attempts_in_a_minute(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => $user->email, 'password' => 'salah'])->assertStatus(401);
        }

        // Percobaan ke-6 ditolak walaupun passwordnya benar.
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
    }

    public function test_token_expires_after_configured_lifetime(): void
    {
        $this->assertSame(480, config('sanctum.expiration'));

        $token = User::factory()->create()->createToken('uji')->plainTextToken;

        $this->withToken($token)->getJson('/api/equipment')->assertOk();

        $this->travel(481)->minutes();
        // Di dunia nyata tiap permintaan HTTP memulai autentikasi dari nol; dalam satu tes, pengguna
        // hasil permintaan pertama masih tersimpan di guard dan harus dilupakan dulu.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/equipment')->assertUnauthorized();
    }
}
