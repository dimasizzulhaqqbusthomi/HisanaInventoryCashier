<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Faisal Kecap',
            'email' => 'admin.hisana@gmail.com',
            'password' => Hash::make('admin12345'),
        ]);
        User::create([
            'name' => 'Dewi Putri',
            'email' => 'cashier.hisana@gmail.com',
            'password' => Hash::make('cashier12345'),
        ]);
    }
}
