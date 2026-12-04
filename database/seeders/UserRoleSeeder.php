<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'nama'       => 'Administrator',
                'email'      => 'admin@wismilak.com',
                'no_telepon' => '081239204404',
                'role'       => 'admin',
                'password'   => Hash::make('123'),
            ],
            [
                'nama'       => 'Supervisor 1',
                'email'      => 'supervisor@wismilak.com',
                'no_telepon' => '081239204404',
                'role'       => 'supervisor',
                'password'   => Hash::make('123'),
            ],
            [
                'nama'       => 'Supervisor 2',
                'email'      => 'supervisor2@wismilak.com',
                'no_telepon' => '081239204404',
                'role'       => 'supervisor',
                'password'   => Hash::make('123'),
            ],
            [
                'nama'       => 'Officer 1',
                'email'      => 'officer@wismilak.com',
                'no_telepon' => '081239204404',
                'role'       => 'officer',
                'password'   => Hash::make('123'),
            ],
            [
                'nama'       => 'Officer 2',
                'email'      => 'officer2@wismilak.com',
                'no_telepon' => '081239204404',
                'role'       => 'officer',
                'password'   => Hash::make('123'),
            ],
            [
                'nama'       => 'Staff 1',
                'email'      => 'staff1@wismilak.com',
                'no_telepon' => '081239204404',
                'role'       => 'tim',
                'password'   => Hash::make('123'),
            ],
            [
                'nama'       => 'Staff 2',
                'email'      => 'staff2@wismilak.com',
                'no_telepon' => '081239204404',
                'role'       => 'tim',
                'password'   => Hash::make('123'),
            ],
            [
                'nama'       => 'Staff 3',
                'email'      => 'staff3@wismilak.com',
                'no_telepon' => '081239204404',
                'role'       => 'tim',
                'password'   => Hash::make('123'),
            ],
            [
                'nama'       => 'Staff 4',
                'email'      => 'staff4@wismilak.com',
                'no_telepon' => '081239204404',
                'role'       => 'tim',
                'password'   => Hash::make('123'),
            ],
        ];

        // 1. Ambil seluruh list email yang diizinkan
        $allowedEmails = array_column($users, 'email');

        // 2. Hapus semua data user lama yang email-nya tidak ada di list atas
        User::whereNotIn('email', $allowedEmails)->delete();

        // 3. Masukkan atau update user yang ada di list seeder
        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }
    }
}