<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogSeed extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () { 
            $colors = [
                ['name_en' => 'Black', 'name_kh' => 'ខ្មៅ', 'code' => '#000000'],
                ['name_en' => 'White', 'name_kh' => 'ស', 'code' => '#FFFFFF'],
                ['name_en' => 'Red', 'name_kh' => 'ក្រហម', 'code' => '#FF0000'],
                ['name_en' => 'Green', 'name_kh' => 'បៃតង', 'code' => '#008000'],
                ['name_en' => 'Blue', 'name_kh' => 'ខៀវ', 'code' => '#0000FF'],
                ['name_en' => 'Yellow', 'name_kh' => 'លឿង', 'code' => '#FFFF00'],
                ['name_en' => 'Orange', 'name_kh' => 'ទឹកក្រូច', 'code' => '#FFA500'],
                ['name_en' => 'Purple', 'name_kh' => 'ស្វាយ', 'code' => '#800080'],
                ['name_en' => 'Pink', 'name_kh' => 'ផ្កាឈូក', 'code' => '#FFC0CB'],
                ['name_en' => 'Gray', 'name_kh' => 'ប្រផេះ', 'code' => '#808080'],
                ['name_en' => 'Brown', 'name_kh' => 'ត្នោត', 'code' => '#A52A2A'],
                ['name_en' => 'Navy', 'name_kh' => 'ខៀវចាស់', 'code' => '#000080'],
                ['name_en' => 'Light Blue', 'name_kh' => 'ខៀវស្រាល', 'code' => '#ADD8E6'],
                ['name_en' => 'Dark Green', 'name_kh' => 'បៃតងចាស់', 'code' => '#006400'],
                ['name_en' => 'Gold', 'name_kh' => 'មាស', 'code' => '#FFD700'],
                ['name_en' => 'Silver', 'name_kh' => 'ប្រាក់', 'code' => '#C0C0C0'],
                ['name_en' => 'Beige', 'name_kh' => 'បន៍ត្នោតខ្ចី', 'code' => '#F5F5DC'],
                ['name_en' => 'Maroon', 'name_kh' => 'ក្រហមចាស់', 'code' => '#800000'],
                ['name_en' => 'Cream', 'name_kh' => 'ពណ៌ក្រែម', 'code' => '#FFFDD0'],
                ['name_en' => 'Mixed', 'name_kh' => 'ចម្រុះ', 'code' => null],
            ];

            foreach ($colors as $color) {
                DB::table('colors')->updateOrInsert(
                    ['name_en' => $color['name_en']],
                    [
                        'name_kh' => $color['name_kh'],
                        'code' => $color['code'],
                        'is_active' => true,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Sizes (Global)
            |--------------------------------------------------------------------------
            */

            $sizes = [
                ['name_en' => 'XS', 'name_kh' => 'តូចបំផុត'],
                ['name_en' => 'S', 'name_kh' => 'តូច'],
                ['name_en' => 'M', 'name_kh' => 'មធ្យម'],
                ['name_en' => 'L', 'name_kh' => 'ធំ'],
                ['name_en' => 'XL', 'name_kh' => 'ធំ'],
                ['name_en' => 'XXL', 'name_kh' => 'ធំ'],
                ['name_en' => 'XXXL', 'name_kh' => 'ធំ'],
                ['name_en' => 'Free Size', 'name_kh' => 'ទំហំមួយ'],
                ['name_en' => 'Small', 'name_kh' => 'តូច'],
                ['name_en' => 'Medium', 'name_kh' => 'មធ្យម'],
                ['name_en' => 'Large', 'name_kh' => 'ធំ'],
                ['name_en' => '28', 'name_kh' => null],
                ['name_en' => '29', 'name_kh' => null],
                ['name_en' => '30', 'name_kh' => null],
                ['name_en' => '31', 'name_kh' => null],
                ['name_en' => '32', 'name_kh' => null],
                ['name_en' => '33', 'name_kh' => null],
                ['name_en' => '34', 'name_kh' => null],
                ['name_en' => '35', 'name_kh' => null],
                ['name_en' => '36', 'name_kh' => null],
                ['name_en' => '37', 'name_kh' => null],
                ['name_en' => '38', 'name_kh' => null],
                ['name_en' => '39', 'name_kh' => null],
                ['name_en' => '40', 'name_kh' => null],
                ['name_en' => '41', 'name_kh' => null],
                ['name_en' => '42', 'name_kh' => null],
                ['name_en' => '43', 'name_kh' => null],
                ['name_en' => '44', 'name_kh' => null],
                ['name_en' => '45', 'name_kh' => null],
            ];

            foreach ($sizes as $size) {
                DB::table('sizes')->updateOrInsert(
                    ['name_en' => $size['name_en']],
                    [
                        'name_kh' => $size['name_kh'],
                        'is_active' => true,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Categories (Per Client)
            |--------------------------------------------------------------------------
            */

            $categories = [
                [
                    'name_en' => 'Clothing',
                    'name_kh' => 'សម្លៀកបំពាក់',
                    'children' => [
                        ['name_en' => 'Shirts', 'name_kh' => 'អាវ'],
                        ['name_en' => 'T-Shirts', 'name_kh' => 'អាវយឺត'],
                        ['name_en' => 'Pants', 'name_kh' => 'ខោ'],
                        ['name_en' => 'Jeans', 'name_kh' => 'ខោខូវប៊យ'],
                        ['name_en' => 'Jackets', 'name_kh' => 'អាវក្រៅ'],
                        ['name_en' => 'Dresses', 'name_kh' => 'រ៉ូប'],
                        ['name_en' => 'Shorts', 'name_kh' => 'ខោខ្លី'],
                    ],
                ],
                [
                    'name_en' => 'Footwear',
                    'name_kh' => 'ស្បែកជើង',
                    'children' => [
                        ['name_en' => 'Sneakers', 'name_kh' => 'ស្បែកជើងកីឡា'],
                        ['name_en' => 'Sandals', 'name_kh' => 'ស្បែកជើងផ្ទាត់'],
                        ['name_en' => 'Formal Shoes', 'name_kh' => 'ស្បែកជើងផ្លូវការ'],
                        ['name_en' => 'Slippers', 'name_kh' => 'ស្បែកជើងស្លីប'],
                    ],
                ],
                [
                    'name_en' => 'Accessories',
                    'name_kh' => 'គ្រឿងបន្ថែម',
                    'children' => [
                        ['name_en' => 'Watches', 'name_kh' => 'នាឡិកា'],
                        ['name_en' => 'Bags', 'name_kh' => 'កាបូប'],
                        ['name_en' => 'Belts', 'name_kh' => 'ខ្សែក្រវ៉ាត់'],
                        ['name_en' => 'Wallets', 'name_kh' => 'កាបូបលុយ'],
                        ['name_en' => 'Hats', 'name_kh' => 'មួក'],
                    ],
                ],
                [
                    'name_en' => 'Electronics',
                    'name_kh' => 'គ្រឿងអេឡិចត្រូនិក',
                    'children' => [
                        ['name_en' => 'Mobile Phones', 'name_kh' => 'ទូរស័ព្ទដៃ'],
                        ['name_en' => 'Computers', 'name_kh' => 'កុំព្យូទ័រ'],
                        ['name_en' => 'Audio', 'name_kh' => 'ឧបករណ៍សំឡេង'],
                        ['name_en' => 'Accessories', 'name_kh' => 'គ្រឿងបន្ថែម'],
                    ],
                ],
                [
                    'name_en' => 'Beauty & Personal Care',
                    'name_kh' => 'សម្រស់ និងការថែរក្សាផ្ទាល់ខ្លួន',
                    'children' => [
                        ['name_en' => 'Skincare', 'name_kh' => 'ផលិតផលថែរក្សាស្បែក'],
                        ['name_en' => 'Makeup', 'name_kh' => 'គ្រឿងសម្អាង'],
                        ['name_en' => 'Hair Care', 'name_kh' => 'ផលិតផលថែរក្សាសក់'],
                        ['name_en' => 'Perfume', 'name_kh' => 'ទឹកអប់'],
                    ],
                ],
                [
                    'name_en' => 'Home & Living',
                    'name_kh' => 'ផ្ទះ និងការរស់នៅ',
                    'children' => [
                        ['name_en' => 'Furniture', 'name_kh' => 'គ្រឿងសង្ហារឹម'],
                        ['name_en' => 'Kitchenware', 'name_kh' => 'សម្ភារៈផ្ទះបាយ'],
                        ['name_en' => 'Home Decoration', 'name_kh' => 'គ្រឿងតុបតែងផ្ទះ'],
                    ],
                ],
                [
                    'name_en' => 'Food & Beverages',
                    'name_kh' => 'អាហារ និងភេសជ្ជៈ',
                    'children' => [
                        ['name_en' => 'Food', 'name_kh' => 'អាហារ'],
                        ['name_en' => 'Beverages', 'name_kh' => 'ភេសជ្ជៈ'],
                        ['name_en' => 'Snacks', 'name_kh' => 'អាហារសម្រន់'],
                    ],
                ],
                [
                    'name_en' => 'Other',
                    'name_kh' => 'ផ្សេងៗ',
                    'children' => [],
                ],
            ];

            /*
            |--------------------------------------------------------------------------
            | Seed Data For Each Client
            |--------------------------------------------------------------------------
            */

            $clients = DB::table('clients')->get();

            foreach ($clients as $client) {

                // Create Categories
                $categoryIds = [];

                foreach ($categories as $category) {
                    DB::table('categories')->updateOrInsert(
                        [
                            'client_id' => $client->id,
                            'parent_id' => null,
                            'name_en' => $category['name_en'],
                        ],
                        [
                            'name_kh' => $category['name_kh'],
                            'is_active' => true,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );

                    $parentId = DB::table('categories')
                        ->where('client_id', $client->id)
                        ->whereNull('parent_id')
                        ->where('name_en', $category['name_en'])
                        ->value('id');

                    $categoryIds[$category['name_en']] = $parentId;

                    foreach ($category['children'] as $child) {
                        DB::table('categories')->updateOrInsert(
                            [
                                'client_id' => $client->id,
                                'parent_id' => $parentId,
                                'name_en' => $child['name_en'],
                            ],
                            [
                                'name_kh' => $child['name_kh'],
                                'is_active' => true,
                                'updated_at' => now(),
                                'created_at' => now(),
                            ]
                        );

                        $childId = DB::table('categories')
                            ->where('client_id', $client->id)
                            ->where('parent_id', $parentId)
                            ->where('name_en', $child['name_en'])
                            ->value('id');

                        $categoryIds[$child['name_en']] = $childId;
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Brands (Per Client)
                |--------------------------------------------------------------------------
                */

                $brands = [
                    ['name_en' => 'Generic', 'name_kh' => 'ទូទៅ'],
                    ['name_en' => 'Sample Brand', 'name_kh' => 'ម៉ាកគំរូ'],
                ];

                $brandIds = [];

                foreach ($brands as $brand) {
                    DB::table('brands')->updateOrInsert(
                        [
                            'client_id' => $client->id,
                            'name_en' => $brand['name_en'],
                        ],
                        [
                            'name_kh' => $brand['name_kh'],
                            'is_active' => true,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );

                    $brandIds[$brand['name_en']] = DB::table('brands')
                        ->where('client_id', $client->id)
                        ->where('name_en', $brand['name_en'])
                        ->value('id');
                }

                /*
                |--------------------------------------------------------------------------
                | Get Color & Size IDs
                |--------------------------------------------------------------------------
                */

                $colorIds = DB::table('colors')
                    ->pluck('id', 'name_en')
                    ->toArray();

                $sizeIds = DB::table('sizes')
                    ->pluck('id', 'name_en')
                    ->toArray();

                /*
                |--------------------------------------------------------------------------
                | Sample Products
                |--------------------------------------------------------------------------
                */

                $products = [
                    [
                        'code' => 'TSHIRT',
                        'name_en' => 'Classic T-Shirt',
                        'name_kh' => 'អាវយឺតបុរាណ',
                        'description' => 'Comfortable everyday cotton T-shirt.',
                        'category' => 'T-Shirts',
                        'brand' => 'Generic',
                        'base_price' => 12.00,
                        'cost_price' => 7.00,
                        'variants' => [
                            ['color' => 'Black', 'sizes' => ['S', 'M', 'L']],
                            ['color' => 'White', 'sizes' => ['S', 'M', 'L']],
                        ],
                    ],
                    [
                        'code' => 'JEANS',
                        'name_en' => 'Classic Jeans',
                        'name_kh' => 'ខោខូវប៊យ',
                        'description' => 'Classic casual denim jeans.',
                        'category' => 'Jeans',
                        'brand' => 'Sample Brand',
                        'base_price' => 25.00,
                        'cost_price' => 15.00,
                        'variants' => [
                            ['color' => 'Blue', 'sizes' => ['30', '32', '34']],
                            ['color' => 'Black', 'sizes' => ['30', '32', '34']],
                        ],
                    ],
                    [
                        'code' => 'SNEAKER',
                        'name_en' => 'Casual Sneakers',
                        'name_kh' => 'ស្បែកជើងកីឡា',
                        'description' => 'Comfortable everyday casual sneakers.',
                        'category' => 'Sneakers',
                        'brand' => 'Generic',
                        'base_price' => 35.00,
                        'cost_price' => 22.00,
                        'variants' => [
                            ['color' => 'Black', 'sizes' => ['40', '41', '42']],
                            ['color' => 'White', 'sizes' => ['40', '41', '42']],
                        ],
                    ],
                ];

                foreach ($products as $product) {

                    // Find existing product or generate UUID
                    $productId = DB::table('products')
                        ->where('client_id', $client->id)
                        ->where('name_en', $product['name_en'])
                        ->value('id') ?? (string) Str::uuid();

                    DB::table('products')->updateOrInsert(
                        ['id' => $productId],
                        [
                            'client_id' => $client->id,
                            'category_id' => $categoryIds[$product['category']] ?? null,
                            'brand_id' => $brandIds[$product['brand']] ?? null,
                            'name_en' => $product['name_en'],
                            'name_kh' => $product['name_kh'],
                            'description' => $product['description'],
                            'base_price' => $product['base_price'],
                            'is_active' => true,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Product Variants
                    |--------------------------------------------------------------------------
                    */

                    foreach ($product['variants'] as $variantGroup) {

                        $colorId = $colorIds[$variantGroup['color']];

                        foreach ($variantGroup['sizes'] as $sizeName) {

                            $sizeId = $sizeIds[$sizeName];

                            $sku = 'C' . $client->id
                                . '-' . $product['code']
                                . '-' . strtoupper(substr($variantGroup['color'], 0, 3))
                                . '-' . $sizeName;

                            $variantName = $variantGroup['color'] . ' / ' . $sizeName;

                            $variantId = DB::table('variants')
                                ->where('sku', $sku)
                                ->value('id') ?? (string) Str::uuid();

                            DB::table('variants')->updateOrInsert(
                                ['id' => $variantId],
                                [
                                    'product_id' => $productId,
                                    'color_id' => $colorId,
                                    'size_id' => $sizeId,
                                    'sku' => $sku,
                                    'barcode' => null,
                                    'name_en' => $variantName,
                                    'name_kh' => null,
                                    'price' => $product['base_price'],
                                    'cost_price' => $product['cost_price'],
                                    'is_active' => true,
                                    'updated_at' => now(),
                                    'created_at' => now(),
                                ]
                            );
                        }
                    }
                }
            }
        });
    }
}
