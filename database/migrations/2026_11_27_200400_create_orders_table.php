<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->char('access_token', 64)->unique();
            $table->char('idempotency_key', 36)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->enum('status', [
                'pending_confirmation',
                'confirmed',
                'preparing',
                'shipped',
                'delivered',
                'cancelled',
            ]);
            $table->enum('payment_method', ['cod'])->default('cod');
            $table->foreignId('wilaya_id')->constrained()->restrictOnDelete();
            $table->foreignId('commune_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 160);
            $table->string('customer_phone', 20);
            $table->string('wilaya_name', 120);
            $table->string('commune_name', 120);
            $table->string('delivery_address', 500);
            $table->text('customer_note')->nullable();
            $table->char('locale', 2);
            $table->char('currency', 3)->default('DZD');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('delivery_fee', 12, 2);
            $table->decimal('total', 12, 2);
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('preparing_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('customer_phone');
            $table->index('delivered_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
