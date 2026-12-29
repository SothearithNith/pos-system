
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->nullable()->constrained('clients')->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name_en');
            $t->string('name_kh')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            $t->unique(['client_id', 'parent_id', 'name_en']);
        });

        Schema::create('brands', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->nullable()->constrained('clients')->cascadeOnDelete();
            $t->string('name_en');
            $t->string('name_kh')->nullable();
            $t->string('logo')->nullable();
            $t->text('logo_url')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            $t->unique(['client_id', 'name_en']);
        });

        // Units
        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->nullable()->constrained('clients')->cascadeOnDelete();
            $t->string('name_en');
            $t->string('name_kh')->nullable();
            $t->string('short_name', 30);
            $t->boolean('allow_decimal')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            $t->unique(['client_id', 'name_en'], 'units_client_name_unique');
            $t->index(['client_id', 'is_active']);
        });

        Schema::create('products', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $t->unsignedTinyInteger('type')->default(0); // 0 standard, 1 service, 2 combo
            $t->boolean('has_serial')->default(false);
            $t->string('name_en');
            $t->string('name_kh')->nullable();
            $t->text('description')->nullable();
            $t->string('image_url')->nullable();
            $t->text('image_link')->nullable();
            $t->decimal('base_price', 12, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            $t->unique(['client_id', 'name_en']);
        });

        Schema::create('colors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->nullable()->constrained('clients')->cascadeOnDelete();
            $t->string('name_en')->unique();
            $t->string('name_kh')->nullable();
            $t->string('code', 20)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('sizes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->nullable()->constrained('clients')->cascadeOnDelete();
            $t->string('name_en')->unique();
            $t->string('name_kh')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('variants', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $t->foreignId('color_id')->nullable()->constrained('colors')->nullOnDelete();
            $t->foreignId('size_id')->nullable()->constrained('sizes')->nullOnDelete();

            $t->string('sku')->unique();
            $t->string('barcode')->nullable()->index();
            $t->string('name_en');
            $t->string('name_kh')->nullable();
            $t->decimal('price', 12, 2);
            $t->decimal('cost_price', 12, 2)->default(0);
            $t->string('image_url')->nullable();
            $t->text('image_link')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            $t->unique(
                ['product_id', 'name_en', 'color_id', 'size_id'],
                'variants_product_name_color_size_unique'
            );
        });

        Schema::create('product_combo_items', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('combo_product_id')->constrained('products')->cascadeOnDelete();
            $t->foreignUuid('variant_id')->constrained('variants')->cascadeOnDelete();
            $t->unsignedInteger('quantity')->default(1);
            // Rows with the same group_no are choices for one line. Null = fixed item.
            $t->unsignedSmallInteger('group_no')->nullable();
            $t->string('group_name', 100)->nullable();
            $t->timestamps();

            $t->unique(['combo_product_id', 'variant_id']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('product_combo_items');
        Schema::dropIfExists('variants');
        Schema::dropIfExists('sizes');
        Schema::dropIfExists('colors');
        Schema::dropIfExists('products');
        Schema::dropIfExists('units');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');

    }
};
