<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClientsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $clients = [
                [
                    'name_en' => 'Demo',
                    'name_kh' => 'ឌីម៉ូ',
                    'tin_no' => 'KOO9-10003032',
                    'contact' => 'demo@cafe.com',
                    'address' => 'Meanchey, Phnom Penh',
                    'logo' => null,
                    'base_currency' => 'KHR',
                    'expired_at' => null,
                    'is_active' => true,
                    'created_by' => 1,
                ],
            ];

            foreach ($clients as $data) {
                $client = Client::create($data);

                $client->branches()->create([
                    'name_en' => 'Head Office',
                    'name_kh' => 'ទីស្នាក់ការកណ្តាល',
                    'abbreviation' => 'HO',
                    'logo' => null,
                    'phone' => null,
                    'address' => $client->address,
                    'is_active' => true,
                    'created_by' => 1,
                ]);
            }
        });
    }
}
