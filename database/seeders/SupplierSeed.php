<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeed extends Seeder
{
    public function run(): void
    {
        $supp = [
            [
                'code' => 'GS0000007',
                'name_en' => 'General Supplier',
                'name_kh' => 'អ្នកផ្គត់ផ្គង់ទូទៅ',
                'is_active' => true,
            ],
        ];

        foreach ($supp as $d) {
            Supplier::updateOrCreate(
                [
                    'client_id' => null,
                    'code' => $d['code'],
                ],
                $d
            );
        }
    }
}
