<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            MenuSeeder::class,
            RoleSeeder::class,
            MasterAdminSeeder::class,
            ClientsSeeder::class,
            CatalogSeed::class,
            CustomerPaymentSeeder::class,
            SupplierSeed::class,
            StockSeeder::class,
            PlanSeeder::class,
            CambodiaTaxSeeder::class,
            ExpenseCategorySeeder::class
        ]);
    }
}
