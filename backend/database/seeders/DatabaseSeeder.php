<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Tanpa nilai bawaan: password yang tertulis di kode berarti diketahui semua orang.
        $email = config('app.admin.email');
        $password = config('app.admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('ADMIN_EMAIL dan ADMIN_PASSWORD wajib diisi (lihat .env.example).');
        }

        if (strlen($password) < 12) {
            throw new RuntimeException('ADMIN_PASSWORD minimal 12 karakter.');
        }

        User::updateOrCreate(['email' => $email], ['name' => 'Admin Lab', 'password' => $password]);

        if (Equipment::count() === 0) {
            Equipment::create(['name' => 'Oscilloscope', 'code' => 'ALT-0001', 'category' => 'Elektronika', 'condition' => 'baik', 'quantity' => 3]);
            Equipment::create(['name' => 'Multimeter Digital', 'code' => 'ALT-0002', 'category' => 'Ukur', 'condition' => 'baik', 'quantity' => 10]);
        }
    }
}
