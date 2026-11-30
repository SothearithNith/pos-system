<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CustomerPaymentSeeder extends Seeder
{
    public function run(): void
    {
        $payments = [
            [
                'code' => 'cash',
                'name_en' => 'Cash',
                'name_kh' => 'សាច់ប្រាក់',
                'type' => 'cash',
                'is_cash' => true,
                'is_default' => true,
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'code' => 'card',
                'name_en' => 'Card',
                'name_kh' => 'កាតធនាគារ',
                'type' => 'card',
                'is_cash' => false,
                'is_default' => true,
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'code' => 'khqr',
                'name_en' => 'KH-QR',
                'name_kh' => 'KH-QR',
                'type' => 'qr',
                'is_cash' => false,
                'is_default' => true,
                'sort_order' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($payments as $payment) {
            PaymentMethod::updateOrCreate(
                [
                    'client_id' => null,
                    'code' => $payment['code'],
                ],
                $payment
            );
        }
    }
}
