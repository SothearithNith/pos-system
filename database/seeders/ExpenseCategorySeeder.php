<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
  public function run(): void
    {
        $categories = [
            [
                'slug' => 'rent',
                'name_en' => 'Rent',
                'name_kh' => 'ថ្លៃជួល',
                'description' => 'Office, shop, and building rental expenses.',
            ],
            [
                'slug' => 'utilities',
                'name_en' => 'Utilities',
                'name_kh' => 'ថ្លៃទឹក និងភ្លើង',
                'description' => 'Electricity, water, and other utility bills.',
            ],
            [
                'slug' => 'salaries',
                'name_en' => 'Salaries & Wages',
                'name_kh' => 'ប្រាក់ខែ និងប្រាក់ឈ្នួល',
                'description' => 'Employee salaries, wages, and allowances.',
            ],
            [
                'slug' => 'transportation',
                'name_en' => 'Transportation',
                'name_kh' => 'ថ្លៃធ្វើដំណើរ',
                'description' => 'Fuel, delivery, and transportation costs.',
            ],
            [
                'slug' => 'office-supplies',
                'name_en' => 'Office Supplies',
                'name_kh' => 'សម្ភារៈការិយាល័យ',
                'description' => 'Stationery and general office supplies.',
            ],
            [
                'slug' => 'maintenance',
                'name_en' => 'Maintenance & Repairs',
                'name_kh' => 'ថែទាំ និងជួសជុល',
                'description' => 'Equipment, building, and vehicle maintenance.',
            ],
            [
                'slug' => 'marketing',
                'name_en' => 'Marketing & Advertising',
                'name_kh' => 'ទីផ្សារ និងការផ្សព្វផ្សាយ',
                'description' => 'Advertising, promotions, and marketing costs.',
            ],
            [
                'slug' => 'internet-phone',
                'name_en' => 'Internet & Phone',
                'name_kh' => 'អ៊ីនធឺណិត និងទូរស័ព្ទ',
                'description' => 'Internet subscriptions and telephone bills.',
            ],
            [
                'slug' => 'taxes-licenses',
                'name_en' => 'Taxes & Licenses',
                'name_kh' => 'ពន្ធ និងអាជ្ញាបណ្ណ',
                'description' => 'Business taxes, permits, and licenses.',
            ],
            [
                'slug' => 'insurance',
                'name_en' => 'Insurance',
                'name_kh' => 'ធានារ៉ាប់រង',
                'description' => 'Business and employee insurance expenses.',
            ],
            [
                'slug' => 'bank-charges',
                'name_en' => 'Bank Charges',
                'name_kh' => 'សេវាកម្មធនាគារ',
                'description' => 'Bank fees and transaction charges.',
            ],
            [
                'slug' => 'other',
                'name_en' => 'Other Expenses',
                'name_kh' => 'ចំណាយផ្សេងៗ',
                'description' => 'Other miscellaneous business expenses.',
            ],
        ];

        foreach ($categories as $category) {
            ExpenseCategory::updateOrCreate(
                [
                    'client_id' => null,
                    'slug' => $category['slug'],
                ],
                array_merge($category, [
                    'is_active' => true,
                ])
            );
        }
    }
}
