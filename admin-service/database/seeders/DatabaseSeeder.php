<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use MoonShine\Laravel\Models\MoonshineUserRole;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roleId = MoonshineUserRole::firstOrCreate(['name' => 'Admin'])->id;

        $admin = AdminUser::firstOrCreate(
            ['email' => 'admin@demo.local'],
            [
                'name' => 'Admin',
                'password' => 'password123',
                'moonshine_user_role_id' => $roleId,
            ],
        );

        // Лечим уже засеянный plaintext (до фикса) — иначе MoonShine падает
        // на Hash::check с "This password does not use the Bcrypt algorithm."
        if (! Hash::isHashed($admin->password)) {
            $admin->password = 'password123';
            $admin->save();
        }
    }
}
