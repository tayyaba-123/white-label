<?php

namespace Database\Seeders;

use App\Enums\CentralRole;
use App\Models\CentralAdmin;
use Illuminate\Database\Seeder;

class CentralAdminSeeder extends Seeder
{
    public function run(): void
    {
        CentralAdmin::updateOrCreate(['email' => 'superadmin@platform.test'], [
            'name' => 'Sofia Super',
            'password' => 'password',
            'role' => CentralRole::SuperAdmin,
        ]);

        CentralAdmin::updateOrCreate(['email' => 'support@platform.test'], [
            'name' => 'Sam Support',
            'password' => 'password',
            'role' => CentralRole::Support,
        ]);
    }
}
