<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CustomerPreferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // إنشاء بيانات تجريبية لتفضيلات الزبون
        \App\Models\CustomerPreference::create([
            'customer_id' => 1, // تأكد من وجود هذا الزبون
            'preferred_price_min' => 500000,
            'preferred_price_max' => 2000000,
            'preferred_area_min' => 100,
            'preferred_area_max' => 300,
            'preferred_rooms' => 3,
            'preferred_floor' => 2,
            'preferred_type' => 'سكني',
            'preferred_deal_type' => 'فيلا',
            'last_updated' => now(),
        ]);

        \App\Models\CustomerPreference::create([
            'customer_id' => 2, // تأكد من وجود هذا الزبون
            'preferred_price_min' => 300000,
            'preferred_price_max' => 1500000,
            'preferred_area_min' => 80,
            'preferred_area_max' => 200,
            'preferred_rooms' => 2,
            'preferred_floor' => 1,
            'preferred_type' => 'سكني',
            'preferred_deal_type' => 'شقة',
            'last_updated' => now(),
        ]);
    }
}
