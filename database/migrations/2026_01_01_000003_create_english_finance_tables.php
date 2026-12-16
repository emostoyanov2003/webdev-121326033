<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('english_monthly_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('english_children')->restrictOnDelete();
            $table->date('period');
            $table->unsignedInteger('standard_count');
            $table->unsignedInteger('double_count');
            $table->unsignedInteger('total_units');
            $table->unsignedBigInteger('unit_price_cents');
            $table->unsignedTinyInteger('discount_percent');
            $table->unsignedBigInteger('amount_cents');
            $table->unsignedBigInteger('paid_cents')->default(0);
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->unique(['child_id','period'], 'english_fee_child_period');
        });
        Schema::create('english_payment_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('english_children')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('english_users')->restrictOnDelete();
            $table->string('gateway_order', 6)->nullable()->unique();
            $table->string('terminal', 8);
            $table->string('nonce', 32)->unique();
            $table->string('gateway_mode', 12);
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('EUR');
            $table->enum('status', ['pending','paid','failed','review'])->default('pending');
            $table->string('rrn', 12)->nullable();
            $table->string('int_ref', 16)->nullable();
            $table->string('response_code', 16)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index(['child_id','status'], 'english_orders_child_status');
        });
        Schema::create('english_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('english_children')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('english_users')->restrictOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('english_users')->nullOnDelete();
            $table->foreignId('payment_order_id')->nullable()->unique()->constrained('english_payment_orders')->restrictOnDelete();
            $table->string('payment_reference', 100)->unique();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('EUR');
            $table->unsignedBigInteger('unallocated_cents')->default(0);
            $table->enum('payment_method', ['borica','cash','pos']);
            $table->string('gateway_mode', 12)->nullable();
            $table->string('status', 20)->default('paid');
            $table->timestamps();
            $table->index(['child_id','created_at'], 'english_payments_child_date');
        });
        Schema::create('english_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('english_payments')->restrictOnDelete();
            $table->foreignId('monthly_fee_id')->constrained('english_monthly_fees')->restrictOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->timestamps();
            $table->unique(['payment_id','monthly_fee_id'], 'english_payment_fee_unique');
        });
    }
    public function down(): void
    {
        foreach (['english_payment_allocations','english_payments','english_payment_orders','english_monthly_fees'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
