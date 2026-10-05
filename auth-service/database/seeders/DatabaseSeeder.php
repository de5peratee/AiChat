<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@demo.local'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password123'),
                'plan' => 'pro',
                'is_admin' => true,
            ],
        );
        $admin->personas()->firstOrCreate(
            ['name' => 'Админ-странник'],
            ['details' => 'Администратор демо-стенда, знает все миры.', 'is_default' => true],
        );

        $user = User::firstOrCreate(
            ['email' => 'user@demo.local'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('password123'),
                'plan' => 'free',
            ],
        );
        $user->personas()->firstOrCreate(
            ['name' => 'Странник'],
            ['details' => 'Любопытный путешественник между мирами.', 'is_default' => true],
        );
    }
}
