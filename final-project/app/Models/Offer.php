<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    protected $fillable = [
        'property_id', 'original_price', 'offer_price'
    ];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }
}
