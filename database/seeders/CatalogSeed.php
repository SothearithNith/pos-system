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

            /*
            |--------------------------------------------------------------------------
            | 1. Units (Shared)
            |--------------------------------------------------------------------------
            */

            $units = [
                ['name_en' => 'Piece', 'name_kh' => 'ដុំ', 'short_name' => 'pcs', 'allow_decimal' => false],
                ['name_en' => 'Pair', 'name_kh' => 'គូ', 'short_name' => 'pair', 'allow_decimal' => false],
                ['name_en' => 'Kilogram', 'name_kh' => 'គីឡូក្រាម', 'short_name' => 'kg', 'allow_decimal' => true],
                ['name_en' => 'Gram', 'name_kh' => 'ក្រាម', 'short_name' => 'g', 'allow_decimal' => true],
                ['name_en' => 'Liter', 'name_kh' => 'លីត្រ', 'short_name' => 'L', 'allow_decimal' => true],
                ['name_en' => 'Milliliter', 'name_kh' => 'មីលីលីត្រ', 'short_name' => 'ml', 'allow_decimal' => true],
                ['name_en' => 'Meter', 'name_kh' => 'ម៉ែត្រ', 'short_name' => 'm', 'allow_decimal' => true],
                ['name_en' => 'Centimeter', 'name_kh' => 'សង់ទីម៉ែត្រ', 'short_name' => 'cm', 'allow_decimal' => true],
                ['name_en' => 'Box', 'name_kh' => 'ប្រអប់', 'short_name' => 'box', 'allow_decimal' => false],
                ['name_en' => 'Pack', 'name_kh' => 'កញ្ចប់', 'short_name' => 'pack', 'allow_decimal' => false],
                ['name_en' => 'Bottle', 'name_kh' => 'ដប', 'short_name' => 'bottle', 'allow_decimal' => false],
                ['name_en' => 'Can', 'name_kh' => 'កំប៉ុង', 'short_name' => 'can', 'allow_decimal' => false],
                ['name_en' => 'Dozen', 'name_kh' => 'ឡូ', 'short_name' => 'dozen', 'allow_decimal' => false],
                ['name_en' => 'Set', 'name_kh' => 'ឈុត', 'short_name' => 'set', 'allow_decimal' => false],
                ['name_en' => 'Service', 'name_kh' => 'សេវាកម្ម', 'short_name' => 'service', 'allow_decimal' => false],
            ];

            foreach ($units as $unit) {
                DB::table('units')->updateOrInsert(
                    [
                        'client_id' => null,
                        'short_name' => $unit['short_name'],
                    ],
                    [
                        'name_en' => $unit['name_en'],
                        'name_kh' => $unit['name_kh'],
                        'allow_decimal' => $unit['allow_decimal'],
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            $unitIds = DB::table('units')
                ->whereNull('client_id')
                ->pluck('id', 'short_name')
                ->toArray();

            /*
            |--------------------------------------------------------------------------
            | 2. Colors
            |--------------------------------------------------------------------------
            */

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
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 3. Sizes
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
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Categories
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
                    'name_en' => 'Combo Sets',
                    'name_kh' => 'ឈុតកំបូ',
                    'children' => [],
                ],
                [
                    'name_en' => 'Services',
                    'name_kh' => 'សេវាកម្ម',
                    'children' => [],
                ],
                [
                    'name_en' => 'Other',
                    'name_kh' => 'ផ្សេងៗ',
                    'children' => [],
                ],
            ];

            $colorIds = DB::table('colors')->pluck('id', 'name_en')->toArray();
            $sizeIds = DB::table('sizes')->pluck('id', 'name_en')->toArray();

            /*
            |--------------------------------------------------------------------------
            | 5. Seed for Each Client
            |--------------------------------------------------------------------------
            */

            $clients = DB::table('clients')->get();

            foreach ($clients as $client) {

                /*
                |--------------------------------------------------------------------------
                | Categories
                |--------------------------------------------------------------------------
                */

                $categoryIds = [];

                foreach ($categories as $category) {

                    DB::table('categories')->updateOrInsert(
                        [
                            'parent_id' => null,
                            'name_en' => $category['name_en'],
                        ],
                        [
                            'name_kh' => $category['name_kh'],
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );

                    $parentId = DB::table('categories')
                        ->whereNull('parent_id')
                        ->where('name_en', $category['name_en'])
                        ->value('id');

                    $categoryIds[$category['name_en']] = $parentId;

                    foreach ($category['children'] as $child) {

                        DB::table('categories')->updateOrInsert(
                            [
                                'parent_id' => $parentId,
                                'name_en' => $child['name_en'],
                            ],
                            [
                                'name_kh' => $child['name_kh'],
                                'is_active' => true,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );

                        $childId = DB::table('categories')
                            ->where('parent_id', $parentId)
                            ->where('name_en', $child['name_en'])
                            ->value('id');

                        $categoryIds[$child['name_en']] = $childId;
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Brands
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
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );

                    $brandIds[$brand['name_en']] = DB::table('brands')
                        ->where('client_id', $client->id)
                        ->where('name_en', $brand['name_en'])
                        ->value('id');
                }

                $variantIdBySku = [];

                /*
                |--------------------------------------------------------------------------
                | Standard Products
                |--------------------------------------------------------------------------
                */

                $standardProducts = [
                    [
                        'code' => 'SHIRT',
                        'name_en' => 'Classic T-Shirt',
                        'name_kh' => 'អាវយឺតបុរាណ',
                        'description' => 'Comfortable everyday cotton T-shirt.',
                        'category' => 'T-Shirts',
                        'brand' => 'Generic',
                        'unit' => 'pcs',
                        'base_price' => 12.00,
                        'cost_price' => 7.00,
                        'variants' => [
                            ['color' => 'Black', 'size' => 'M'],
                            ['color' => 'White', 'size' => 'L'],
                        ],
                    ],
                    [
                        'code' => 'SHOE',
                        'name_en' => 'Casual Sneakers',
                        'name_kh' => 'ស្បែកជើងកីឡា',
                        'description' => 'Comfortable everyday casual sneakers.',
                        'category' => 'Sneakers',
                        'brand' => 'Sample Brand',
                        'unit' => 'pair',
                        'base_price' => 35.00,
                        'cost_price' => 22.00,
                        'variants' => [
                            ['color' => 'Black', 'size' => '42'],
                            ['color' => 'White', 'size' => '41'],
                        ],
                    ],
                ];

                foreach ($standardProducts as $product) {

                    $productId = DB::table('products')
                        ->where('client_id', $client->id)
                        ->where('name_en', $product['name_en'])
                        ->value('id') ?? (string) Str::uuid();

                    DB::table('products')->updateOrInsert(
                        ['id' => $productId],
                        [
                            'client_id' => $client->id,
                            'unit_id' => $unitIds[$product['unit']],
                            'category_id' => $categoryIds[$product['category']] ?? null,
                            'brand_id' => $brandIds[$product['brand']] ?? null,
                            'type' => 0,
                            'name_en' => $product['name_en'],
                            'name_kh' => $product['name_kh'],
                            'description' => $product['description'],
                            'base_price' => $product['base_price'],
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );

                    foreach ($product['variants'] as $v) {

                        $sku = "C{$client->id}-{$product['code']}-"
                            . strtoupper(substr($v['color'], 0, 3))
                            . "-{$v['size']}";

                        $variantId = DB::table('variants')
                            ->where('sku', $sku)
                            ->value('id') ?? (string) Str::uuid();

                        DB::table('variants')->updateOrInsert(
                            ['id' => $variantId],
                            [
                                'product_id' => $productId,
                                'color_id' => $colorIds[$v['color']] ?? null,
                                'size_id' => $sizeIds[$v['size']] ?? null,
                                'sku' => $sku,
                                'barcode' => null,
                                'name_en' => "{$v['color']} / {$v['size']}",
                                'name_kh' => null,
                                'price' => $product['base_price'],
                                'cost_price' => $product['cost_price'],
                                'is_active' => true,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );

                        $variantIdBySku[$sku] = $variantId;
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Service Product
                |--------------------------------------------------------------------------
                */

                $serviceId = DB::table('products')
                    ->where('client_id', $client->id)
                    ->where('name_en', 'Gift Wrapping')
                    ->value('id') ?? (string) Str::uuid();

                DB::table('products')->updateOrInsert(
                    ['id' => $serviceId],
                    [
                        'client_id' => $client->id,
                        'unit_id' => $unitIds['service'],
                        'category_id' => $categoryIds['Services'] ?? null,
                        'brand_id' => null,
                        'type' => 1,
                        'name_en' => 'Gift Wrapping',
                        'name_kh' => 'សេវាវេចខ្ចប់កាដូ',
                        'description' => 'Standard gift wrapping service.',
                        'base_price' => 2.00,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                $serviceSku = "C{$client->id}-SVC-WRAP";

                $serviceVariantId = DB::table('variants')
                    ->where('sku', $serviceSku)
                    ->value('id') ?? (string) Str::uuid();

                DB::table('variants')->updateOrInsert(
                    ['id' => $serviceVariantId],
                    [
                        'product_id' => $serviceId,
                        'color_id' => null,
                        'size_id' => null,
                        'sku' => $serviceSku,
                        'barcode' => null,
                        'name_en' => 'Standard',
                        'name_kh' => 'ស្តង់ដារ',
                        'price' => 2.00,
                        'cost_price' => 0.00,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                /*
                |--------------------------------------------------------------------------
                | Combo Product
                |--------------------------------------------------------------------------
                */

                $comboId = DB::table('products')
                    ->where('client_id', $client->id)
                    ->where('name_en', "Men's Casual Combo")
                    ->value('id') ?? (string) Str::uuid();

                DB::table('products')->updateOrInsert(
                    ['id' => $comboId],
                    [
                        'client_id' => $client->id,
                        'unit_id' => $unitIds['set'],
                        'category_id' => $categoryIds['Combo Sets'] ?? null,
                        'brand_id' => $brandIds['Generic'] ?? null,
                        'type' => 2,
                        'name_en' => "Men's Casual Combo",
                        'name_kh' => 'ឈុតបុរសសាមញ្ញ',
                        'description' => 'Classic T-Shirt (Black / M) + Casual Sneakers (Black / 42).',
                        'base_price' => 42.00,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                $comboSku = "C{$client->id}-COMBO-MEN01";

                $comboVariantId = DB::table('variants')
                    ->where('sku', $comboSku)
                    ->value('id') ?? (string) Str::uuid();

                DB::table('variants')->updateOrInsert(
                    ['id' => $comboVariantId],
                    [
                        'product_id' => $comboId,
                        'color_id' => null,
                        'size_id' => null,
                        'sku' => $comboSku,
                        'barcode' => null,
                        'name_en' => 'Default Set',
                        'name_kh' => 'ឈុតស្តង់ដារ',
                        'price' => 42.00,
                        'cost_price' => 29.00,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                /*
                |--------------------------------------------------------------------------
                | Combo Components
                |--------------------------------------------------------------------------
                */

                $comboComponents = [
                    "C{$client->id}-SHIRT-BLA-M" => 1,
                    "C{$client->id}-SHOE-BLA-42" => 1,
                ];

                foreach ($comboComponents as $sku => $qty) {

                    if (isset($variantIdBySku[$sku])) {

                        DB::table('product_combo_items')->updateOrInsert(
                            [
                                'combo_product_id' => $comboId,
                                'variant_id' => $variantIdBySku[$sku],
                            ],
                            [
                                'quantity' => $qty,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                }
            }
        });
    }
}
