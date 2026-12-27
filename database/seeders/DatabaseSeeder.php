<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $ownerPassword = (string) env('OWNER_PASSWORD', 'changeMe@123');
        if (app()->environment('production') && $ownerPassword === '1@#Admin') {
            throw new \RuntimeException('Set a strong OWNER_PASSWORD before running database seeders in production.');
        }

        $owner = User::firstOrCreate(
            ['username' => env('OWNER_USERNAME', 'owner')],
            [
                'name' => env('OWNER_NAME', 'Hayat Traders'),
                'email' => env('OWNER_EMAIL', 'info@hayattraders.pk'),
                'phone' => null,
                'password' => Hash::make($ownerPassword),
                'is_active' => true,
                'must_change_password' => true,
            ]
        );

        $ownerRole = Role::where('slug', 'owner')->firstOrFail();
        $owner->roles()->syncWithoutDetaching([$ownerRole->id]);

        // $this->call(MasterDataSeeder::class);
    }
}
