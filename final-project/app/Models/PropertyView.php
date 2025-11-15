<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyView extends Model
{
    protected $fillable = [
        'customer_id', 
        'property_id', 
        'viewed_at',
        'view_duration',     // مدة المشاهدة
        'interaction_type',  // نوع التفاعل
        'view_count'         // عدد مرات المشاهدة
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function property()
    {
        return $this->belongsTo(Property::class);
    }
}
