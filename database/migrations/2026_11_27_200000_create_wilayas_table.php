<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wilayas', function (Blueprint $table) {
            $table->id();
            $table->char('code', 2)->unique();
            $table->json('name');
            $table->decimal('delivery_fee', 12, 2)->nullable();
            $table->json('delivery_note')->nullable();
            $table->boolean('is_deliverable')->default(false);
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wilayas');
    }
};
