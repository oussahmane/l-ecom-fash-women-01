<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('size', 32);
            $table->string('color_code', 32);
            $table->json('color_label');
            $table->char('color_hex', 7)->nullable();
            $table->string('sku', 64)->nullable()->unique();
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['product_id', 'size', 'color_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
