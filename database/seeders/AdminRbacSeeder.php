<?php

namespace Database\Seeders;

use App\Support\AdminBootstrapper;
use Illuminate\Database\Seeder;

class AdminRbacSeeder extends Seeder
{
    public function run(): void
    {
        AdminBootstrapper::ensureInitialized();
        AdminBootstrapper::syncCustomersFromOrders();
    }
}
