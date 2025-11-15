<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('customer_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->decimal('preferred_price_min', 15, 2)->nullable();
            $table->decimal('preferred_price_max', 15, 2)->nullable();
            $table->decimal('preferred_area_min', 10, 2)->nullable();
            $table->decimal('preferred_area_max', 10, 2)->nullable();
            $table->integer('preferred_rooms')->nullable();
            $table->integer('preferred_floor')->nullable();
            $table->string('preferred_type')->nullable();
            $table->string('preferred_deal_type')->nullable();
            $table->timestamp('last_updated')->nullable();
            $table->timestamps();
            
            // فهارس لتحسين الأداء
            $table->index('customer_id');
            $table->index('preferred_price_min');
            $table->index('preferred_price_max');
            $table->index('preferred_area_min');
            $table->index('preferred_area_max');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_preferences');
    }
};
