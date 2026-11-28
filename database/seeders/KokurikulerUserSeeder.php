<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KokurikulerUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'kokurikuler@kantin.com'],
            [
                'name' => 'Kelompok Kokurikuler',
                'password' => Hash::make('password'),
                'role' => 'kokurikuler',
            ]
        );
    }
}
