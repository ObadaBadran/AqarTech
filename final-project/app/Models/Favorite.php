<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Favorite extends Model
{
    protected $fillable = [
        'customer_id',
        'property_id',
    ];

  
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

   
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
