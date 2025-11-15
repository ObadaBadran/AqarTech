<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerPreference extends Model
{
    protected $fillable = [
        'customer_id',
        'preferred_price_min',
        'preferred_price_max',
        'preferred_area_min', 
        'preferred_area_max',
        'preferred_rooms',
        'preferred_floor',
        'preferred_type',
        'preferred_deal_type',
        'last_updated'
    ];

    protected $casts = [
        'preferred_price_min' => 'float',
        'preferred_price_max' => 'float',
        'preferred_area_min' => 'float',
        'preferred_area_max' => 'float',
        'preferred_rooms' => 'integer',
        'preferred_floor' => 'integer',
        'last_updated' => 'datetime'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
