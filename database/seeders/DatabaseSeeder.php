<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@mathi.test'], [
            'name' => 'Mathi Admin',
            'phone' => '9876500001',
            'password' => 'Admin@123',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->call(CatalogSeeder::class);

        // Sample customer, orders and reviews so dashboards are not empty in development.
        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
