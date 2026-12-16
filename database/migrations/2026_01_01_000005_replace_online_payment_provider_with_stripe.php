<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Historical records must not be relabelled as payments from a different provider.
        if (DB::table('english_payments')->where('payment_method', 'borica')->exists() ||
            DB::table('english_payment_orders')->where('gateway_mode', '!=', 'demo')->exists()) {
            throw new RuntimeException('Use a new course database or migrate historical online payments separately.');
        }
        // The previous academic copy supported only the old local simulation.
        // Discarding pending local simulations is not necessary: keep them as historical attempts.
        Schema::table('english_payment_orders', function (Blueprint $table) {
            $table->string('stripe_session_id')->nullable()->unique();
            $table->string('stripe_checkout_url', 2048)->nullable();
            $table->string('stripe_payment_intent_id')->nullable()->unique();
        });
        Schema::table('english_payments', function (Blueprint $table) {
            $table->string('stripe_session_id')->nullable()->unique();
            $table->enum('payment_method', ['stripe', 'cash', 'pos'])->change();
        });
        // The legacy terminal/nonce/order columns are kept for compatibility with the previous
        // course schema, but no external terminal or other gateway integration is used.
    }
    public function down(): void
    {
        if (DB::table('english_payments')->where('payment_method', 'stripe')->exists()) {
            throw new RuntimeException('Refusing to remove the Stripe schema while payment history exists.');
        }
        Schema::table('english_payments', function (Blueprint $table) {
            $table->dropUnique(['stripe_session_id']);
            $table->dropColumn('stripe_session_id');
            $table->enum('payment_method', ['borica','cash','pos'])->change();
        });
        Schema::table('english_payment_orders', function (Blueprint $table) {
            $table->dropUnique(['stripe_session_id']);
            $table->dropUnique(['stripe_payment_intent_id']);
            $table->dropColumn(['stripe_session_id','stripe_checkout_url','stripe_payment_intent_id']);
        });
    }
};
