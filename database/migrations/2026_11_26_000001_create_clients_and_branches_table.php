<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('name_en');
            $t->string('name_kh');
            $t->decimal('price_monthly', 10, 2)->default(0);
            $t->unsignedInteger('max_branches')->nullable();   // NULL = unlimited
            $t->unsignedInteger('max_users')->nullable();
            $t->unsignedInteger('max_products')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('clients', function (Blueprint $t) {
            $t->id();
            $t->string('name_en');
            $t->string('name_kh')->nullable();
            $t->string('tin_no')->nullable()->unique();
            $t->string('contact')->nullable();
            $t->string('address')->nullable();
            $t->string('logo')->nullable();
            $t->string('base_currency', 3)->default('USD');   // currency used for reports / customer totals
            $t->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $t->date('plan_expires_at')->nullable();          // NULL = never expires
            $t->boolean('is_active')->default(true);
            $t->unsignedBigInteger('created_by')->nullable(); // platform admin (users table is created later)
            $t->timestamps();
        });

        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $t->string('name_en');
            $t->string('name_kh')->nullable();
            $t->string('abbreviation', 20);
            $t->string('logo')->nullable();
            $t->string('phone')->nullable();
            $t->string('address')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();

            $t->unique(['client_id', 'name_en']);
            $t->unique(['client_id', 'abbreviation']);
        });
    }

    public function down(): void
    {
        // children first: branches -> clients -> plans
        Schema::dropIfExists('branches');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('plans');
    }
};
