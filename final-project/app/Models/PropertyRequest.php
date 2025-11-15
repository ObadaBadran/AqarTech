<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyRequest extends Model
{
     use HasFactory;

     protected $fillable = [
        'customer_id',
        'location',
        'area',
        'rooms',
        'floor',
        'price',
        'type',
        'deal_type',
        'phone',
        
    ];

    protected $casts = [
    'price' => 'float',   
    'area' => 'float',
    'rooms' => 'integer',
    'floor' => 'integer',
];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    // إضافة علاقة مع User للحصول على معلومات المستخدم
    public function user()
    {
        return $this->hasOneThrough(User::class, Customer::class, 'id', 'id', 'customer_id', 'user_id');
    }
}
