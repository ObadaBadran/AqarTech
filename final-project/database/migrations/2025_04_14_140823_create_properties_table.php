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
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('location');
            $table->double('area');
            $table->integer('rooms');
            $table->integer('floor')->nullable();
            $table->decimal('price', 10, 2);
            $table->string('type');
            $table->string('ownership_pdf'); 
            $table->enum('status', ['available', 'rented'])->default('available');
            $table->string('image')->nullable();
    
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
