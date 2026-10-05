<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roleId = MoonshineUserRole::firstOrCreate(['name' => 'Admin'])->id;

        MoonshineUser::firstOrCreate(
            ['email' => 'admin@demo.local'],
            [
                'name' => 'Admin',
                'password' => 'password123',
                'moonshine_user_role_id' => $roleId,
            ],
        );
    }
}
