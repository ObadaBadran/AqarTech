<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Request extends Model
{
    protected $fillable = [
    'customer_id',
    'property_id',
    'request_type',
    'status',
];
 
    public function appointment()
    {
        return $this->hasOne(Appointment::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function contract()
{
    return $this->hasOne(\App\Models\Contract::class, 'request_id');
}
}
