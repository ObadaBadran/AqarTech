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
        Schema::table('properties', function (Blueprint $table) {
            $table->string('deal_type')->after('type')->default('للبيع');
        });

        // تعديل جدول property_requests
        Schema::table('property_requests', function (Blueprint $table) {
            $table->string('deal_type')->after('type')->default('للبيع');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
       Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('deal_type');
        });

        Schema::table('property_requests', function (Blueprint $table) {
            $table->dropColumn('deal_type');
        });
    }
};
