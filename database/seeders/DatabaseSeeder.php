<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create Admin User
        \App\Models\User::create([
            'name' => 'Admin System',
            'email' => 'admin@admin.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'role' => 'admin',
        ]);

        // Create Classroom
        $c = \App\Models\Classroom::create([
            'name' => 'X RPL 1',
            'grade' => 'X',
            'description' => 'Rekayasa Perangkat Lunak 1',
        ]);

        // Create Student
        \App\Models\Student::create([
            'name' => 'Budi Santoso',
            'nis' => '123456',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'classroom_id' => $c->id,
        ]);
    }
}
