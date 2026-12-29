<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Where stock physically lives. branch_id is NULL for clients without branches.
        Schema::create('stock_locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->string('name_en');
            $t->string('name_kh')->nullable();
            $t->string('code', 30);
            $t->boolean('is_default')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            $t->unique(['client_id', 'code']);
        });

        // users were created earlier, so the FK is added now
        Schema::table('users', function (Blueprint $t) {
            $t->foreign('default_location_id')->references('id')->on('stock_locations')->nullOnDelete();
        });

        // Extra locations a user may sell from / manage stock in
        Schema::create('user_locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('location_id')->constrained('stock_locations')->cascadeOnDelete();
            $t->timestamps();

            $t->unique(['user_id', 'location_id']);
        });

        // Current quantity per location + variant
        Schema::create('stocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignId('location_id')->constrained('stock_locations')->cascadeOnDelete();
            $t->foreignUuid('variant_id')->constrained('variants')->cascadeOnDelete();
            $t->integer('quantity')->default(0);
            $t->integer('min_quantity')->default(0);          // low-stock alert level
            $t->decimal('avg_cost', 12, 2)->default(0);
            $t->timestamps();

            $t->unique(['location_id', 'variant_id']);
            $t->index('client_id');
        });

        // Ledger: every change to stock is a row (quantity signed: + in, - out)
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $t->foreignUuid('variant_id')->constrained('variants')->restrictOnDelete();
            // opening | purchase | sale | sale_void | adjustment | transfer_in | transfer_out
            // (stock count differences are written as 'adjustment' via stock_adjustments)
            $t->string('type', 30);
            $t->integer('quantity');
            $t->integer('balance_after');
            $t->decimal('unit_cost', 12, 2)->nullable();
            $t->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $t->string('reference_type', 50)->nullable();     // sales, purchases, stock_adjustments, stock_transfers
            $t->string('reference_id', 36)->nullable();
            $t->string('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();

            $t->index(['location_id', 'variant_id']);
            $t->index(['reference_type', 'reference_id']);
            $t->index(['client_id', 'type']);
            $t->index(['supplier_id', 'type']);
        });

        Schema::create('stock_checks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignId('location_id')->constrained('stock_locations')->cascadeOnDelete();
            $t->string('check_no');
            $t->string('status', 20)->default('draft');       // draft | counting | completed | cancelled
            $t->json('matched_counts')->nullable();
            // when a check is completed, differences are posted through a stock_adjustment (reason 'stock_count')
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();

            $t->unique(['client_id', 'check_no']);
        });

        Schema::create('stock_check_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_check_id')->constrained('stock_checks')->cascadeOnDelete();
            $t->foreignUuid('variant_id')->constrained('variants')->cascadeOnDelete();
            $t->integer('system_qty')->default(0);            // snapshot when check started
            $t->integer('counted_qty')->nullable();
            $t->integer('difference_qty')->default(0);        // counted - system
            $t->string('note')->nullable();
            $t->timestamps();

            $t->unique(['stock_check_id', 'variant_id']);
        });

        // Stock adjustment: any manual correction of stock (count difference, damaged, expired, lost, found ...)
        Schema::create('stock_adjustments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $t->foreignId('stock_check_id')->nullable()->constrained('stock_checks')->nullOnDelete(); // set when created from a stock count
            $t->string('adjustment_no');
            $t->string('reason', 30)->default('other');       // stock_count | damaged | expired | lost | found | other
            $t->string('status', 20)->default('draft');       // draft | approved | cancelled (stock changes on approve)
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();

            $t->unique(['client_id', 'adjustment_no']);
            $t->index(['location_id', 'status']);
        });

        Schema::create('stock_adjustment_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_adjustment_id')->constrained('stock_adjustments')->cascadeOnDelete();
            $t->foreignUuid('variant_id')->constrained('variants')->restrictOnDelete();
            $t->integer('qty_before')->default(0);            // stock at the moment of adjustment
            $t->integer('qty_after')->default(0);             // wanted stock
            $t->integer('difference_qty')->default(0);        // qty_after - qty_before (+ found, - lost)
            $t->decimal('unit_cost', 12, 2)->nullable();      // to value the loss / gain
            $t->string('note')->nullable();
            $t->timestamps();

            $t->unique(['stock_adjustment_id', 'variant_id']);
        });

        Schema::create('stock_transfers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->string('transfer_no');
            $t->foreignId('from_location_id')->constrained('stock_locations')->cascadeOnDelete();
            $t->foreignId('to_location_id')->constrained('stock_locations')->cascadeOnDelete();
            $t->string('status', 20)->default('pending');     // pending | in_transit | received | cancelled
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('received_at')->nullable();
            $t->timestamps();

            $t->unique(['client_id', 'transfer_no']);
        });

        Schema::create('stock_transfer_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_transfer_id')->constrained('stock_transfers')->cascadeOnDelete();
            $t->foreignUuid('variant_id')->constrained('variants')->cascadeOnDelete();
            $t->integer('quantity');
            $t->timestamps();

            $t->unique(['stock_transfer_id', 'variant_id']);
        });
        Schema::create('serial_numbers', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignId('location_id')->nullable()->constrained('stock_locations')->restrictOnDelete();
            $t->foreignUuid('variant_id')->constrained('variants')->restrictOnDelete();
            $t->string('serial_number', 100);
            $t->unsignedTinyInteger('status')->default(0);
            $t->decimal('cost_price', 12, 2)->nullable();
            $t->date('warranty_expires_at')->nullable();
            $t->timestamps();

            $t->unique(['variant_id', 'serial_number']);
            $t->index(['client_id', 'serial_number']); // search by scan
            $t->index(['variant_id', 'location_id', 'status']);       // count stock
        });
    }



    public function down(): void
    {
        // Drop dependent tables first
        Schema::dropIfExists('serial_numbers');

        Schema::dropIfExists('stock_adjustment_items');
        Schema::dropIfExists('stock_adjustments');

        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');

        Schema::dropIfExists('stock_check_items');
        Schema::dropIfExists('stock_checks');

        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stocks');

        Schema::dropIfExists('user_locations');

        // Remove users foreign key before dropping stock_locations
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['default_location_id']);
        });

        Schema::dropIfExists('stock_locations');
    }
};
