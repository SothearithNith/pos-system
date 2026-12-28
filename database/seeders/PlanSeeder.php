<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        // Example prices and limits: change them to yours. null = unlimited
        $plans = [
            ['basic', 'Basic', 'មូលដ្ឋាន', 10, 1, 3, 500],
            ['standard', 'Standard', 'ស្តង់ដារ', 25, 3, 10, 5000],
            ['premium', 'Premium', 'ព្រីមៀម', 50, null, null, null],
        ];

        foreach ($plans as [$slug, $en, $kh, $price, $branches, $users, $products]) {
            Plan::firstOrCreate(['slug' => $slug], [
                'name_en' => $en,
                'name_kh' => $kh,
                'price_monthly' => $price,
                'max_branches' => $branches,
                'max_users' => $users,
                'max_products' => $products,
            ]);
        }
    }
}
