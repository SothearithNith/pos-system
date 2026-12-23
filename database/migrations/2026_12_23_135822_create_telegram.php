<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')
                ->unique()
                ->constrained('clients')
                ->cascadeOnDelete();
            $table->text('bot_token');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('telegram_notification_routes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('client_id')
                ->constrained('clients')
                ->cascadeOnDelete();

            // Reference your StockLocation model
            $table->foreignId('location_id')
                ->constrained('stock_locations')
                ->cascadeOnDelete();

            // Telegram group / channel ID
            $table->string('group_id', 100);

            // Telegram forum topic ID (optional)
            $table->unsignedBigInteger('message_thread_id')->nullable();

            // Sale notifications
            $table->boolean('allow_sale')->default(true);
            $table->boolean('allow_sale_void')->default(true);

            // Financial notifications
            $table->boolean('allow_purchase')->default(true);
            $table->boolean('allow_payment')->default(true);
            $table->boolean('allow_expense')->default(true);
            $table->boolean('allow_refund')->default(true);

            // Inventory notifications
            $table->boolean('allow_stock_transfer')->default(true);
            $table->boolean('allow_stock_adjustment')->default(true);
            $table->boolean('allow_stock_count')->default(true);
            $table->boolean('allow_low_stock')->default(true);

            $table->boolean('is_active')->default(true);
            $table->jsonb('topic_ids')->nullable();
            $table->timestamps();

            // One Telegram group per location per client
            $table->unique(
                ['client_id', 'location_id'],
                'telegram_routes_client_location_unique'
            );

            $table->index(
                ['client_id', 'is_active'],
                'telegram_routes_client_active_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_notification_settings');
        Schema::dropIfExists('telegram_notification_routes');
    }
};
