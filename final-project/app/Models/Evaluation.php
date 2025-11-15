<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evaluation extends Model
{
    protected $fillable = ['customer_id','credibility_rating','service_quality_rating','recommendation'];


    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
