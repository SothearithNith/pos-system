<?php

namespace Database\Seeders;

use App\Models\Tax;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CambodiaTaxSeeder extends Seeder
{
    public function run(): void
    {
        $taxes = [
            [
                'name_en' => 'VAT 10%',
                'name_kh' => 'អាករលើតម្លៃបន្ថែម ១០%',
                'code' => 'VAT10',
                'rate' => 10.00,
                'tax_type' => 'standard',
                'description' => 'Standard VAT rate in Cambodia.',
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'name_en' => 'VAT 0%',
                'name_kh' => 'អាករលើតម្លៃបន្ថែម ០%',
                'code' => 'VAT0',
                'rate' => 0.00,
                'tax_type' => 'zero_rated',
                'description' => 'Zero-rated VAT for qualifying taxable supplies.',
                'is_default' => false,
                'is_active' => true,
            ],
            [
                'name_en' => 'VAT Exempt',
                'name_kh' => 'មិនជាប់អាករលើតម្លៃបន្ថែម',
                'code' => 'VATEX',
                'rate' => 0.00,
                'tax_type' => 'exempt',
                'description' => 'VAT-exempt supplies under Cambodian tax law.',
                'is_default' => false,
                'is_active' => true,
            ],
        ];

        foreach ($taxes as $tax) {
            Tax::updateOrCreate(
                [
                    'client_id' => null,
                    'code' => $tax['code'],
                ],
                $tax
            );
        }
    }
}
