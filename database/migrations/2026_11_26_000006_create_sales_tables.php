
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->decimal('usd_to_khr', 14, 2);
            $t->date('effective_date');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['client_id', 'effective_date']);
            $t->index(['client_id', 'effective_date']);
        });
        Schema::create('cash_registers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $t->string('code', 30);
            $t->string('name_en');
            $t->string('name_kh')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['client_id', 'code']);
            $t->index('location_id');
        });

        Schema::create('cash_shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignId('cash_register_id')->constrained('cash_registers')->restrictOnDelete();
            $t->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $t->decimal('opening_cash', 12, 2)->default(0);
            $t->decimal('expected_cash', 12, 2)->nullable();
            $t->decimal('closing_cash', 12, 2)->nullable();
            $t->decimal('difference', 12, 2)->nullable();
            $t->decimal('opening_cash_khr', 12, 2)->default(0);
            $t->decimal('expected_cash_khr', 12, 2)->nullable();
            $t->decimal('closing_cash_khr', 12, 2)->nullable();
            $t->decimal('difference_khr', 12, 2)->nullable();
            $t->string('status', 20)->default('open');
            $t->text('note')->nullable();
            $t->timestamp('opened_at')->useCurrent();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
            $t->index(['cash_register_id', 'status']);
        });

        Schema::create('sales', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignId('exchange_rate_id')->nullable()->constrained('exchange_rates')->restrictOnDelete();
            $t->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->foreignId('cash_shift_id')->nullable()->constrained('cash_shifts')->nullOnDelete();
            $t->string('invoice_no');
            $t->string('currency', 3)->default('USD');
            $t->decimal('exchange_rate', 14, 4)->default(1);
            $t->decimal('usd_to_khr', 14, 2)->nullable();
            $t->decimal('subtotal', 12, 2)->default(0);
            $t->foreignId('discount_id')->nullable()->constrained('discounts')->nullOnDelete();
            $t->string('discount_source', 20)->nullable();
            $t->string('discount_type', 10)->nullable();
            $t->decimal('discount_value', 12, 2)->default(0);
            $t->decimal('discount_amount', 12, 2)->default(0);
            $t->unsignedBigInteger('tax_id')->nullable();
            $t->string('tax_name')->nullable();
            $t->decimal('tax_rate', 5, 2)->default(0);
            $t->string('tax_type', 20)->nullable();
            $t->decimal('tax_amount', 12, 2)->default(0);
            $t->decimal('total', 12, 2)->default(0);
            $t->decimal('total_base', 14, 2)->default(0);
            $t->decimal('paid_amount', 12, 2)->default(0);
            $t->decimal('change_amount', 12, 2)->default(0);
            $t->string('payment_status', 20)->default('unpaid');
            $t->string('status', 20)->default('completed');
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('sold_at')->useCurrent();
            $t->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('void_reason')->nullable();
            $t->timestamp('voided_at')->nullable();
            $t->timestamps();
            $t->unique(['client_id', 'invoice_no']);
            $t->index(['client_id', 'status', 'sold_at']);
            $t->index(['location_id', 'sold_at']);
            $t->index(['customer_id', 'sold_at']);
            $t->index('exchange_rate_id');
        });
        Schema::create('sale_items', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('sale_id')->constrained('sales')->cascadeOnDelete();
            $t->foreignUuid('product_id')->nullable()->constrained('products')->nullOnDelete();
            $t->foreignUuid('variant_id')->nullable()->constrained('variants')->nullOnDelete();
            // Product snapshots
            $t->string('product_name_en');
            $t->string('product_name_kh')->nullable();
            $t->string('variant_name_en')->nullable();
            $t->string('variant_name_kh')->nullable();
            $t->json('combo_choices')->nullable();
            $t->string('sku')->nullable();
            $t->integer('quantity');
            $t->decimal('unit_price', 12, 2);
            $t->decimal('unit_cost', 12, 2)->default(0);
            // Line-level discount
            $t->foreignId('discount_id')->nullable()->constrained('discounts')->nullOnDelete();
            // percent | fixed
            $t->string('discount_type', 10)->nullable();
            $t->decimal('discount_value', 12, 2)->default(0);
            $t->decimal('discount_amount', 12, 2)->default(0);
            $t->decimal('tax_amount', 12, 2)->default(0);
            $t->decimal('line_total', 12, 2);
            $t->timestamps();
            $t->index('sale_id');
        });


        Schema::create('sale_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('sale_id')->constrained('sales')->cascadeOnDelete();
            $t->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $t->foreignId('exchange_rate_id')->nullable()->constrained('exchange_rates')->restrictOnDelete();
            $t->unsignedBigInteger('cash_shift_id')->nullable()->index();
            $t->decimal('change_usd', 15, 2)->default(0);
            $t->decimal('change_khr', 15, 2)->default(0);
            // Actual received amount
            $t->decimal('amount', 12, 2);
            // USD | KHR
            $t->string('currency', 3)->default('USD');
            $t->decimal('exchange_rate', 14, 4)->default(1);
            // Converted to USD
            $t->decimal('amount_base', 12, 2);
            // Bank / KHQR transaction ID
            $t->string('reference_no')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('paid_at')->useCurrent();
            $t->timestamps();
            $t->index('sale_id');
        });

        Schema::create('quotations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('quote_no');
            $t->decimal('total', 12, 2);
            $t->json('data');
            $t->date('valid_until');
            $t->string('status', 20)->default('open');
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });
        Schema::create('sale_returns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('sale_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 12, 2);
            $t->decimal('refund', 12, 2);
            $t->string('reason');
            $t->json('items'); // [sale_item_id => quantity]
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        // Drop dependent tables first
        Schema::dropIfExists('sale_returns');
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_items');

        // Then drop parent tables
        Schema::dropIfExists('sales');

        Schema::dropIfExists('quotations');

        // Cash register dependencies
        Schema::dropIfExists('cash_shifts');
        Schema::dropIfExists('cash_registers');

        // Exchange rates
        Schema::dropIfExists('exchange_rates');
    }
};
