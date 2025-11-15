<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CancellationRequest extends Model
{
    protected $fillable = ['contract_id', 'customer_id', 'status', 'reason'];

    public function contract()
{
    return $this->belongsTo(Contract::class, 'contract_id');
}

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * جلب معلومات الطلب عبر العقد
     */
    public function request()
    {
        return $this->hasOneThrough(
            \App\Models\Request::class,
            Contract::class,
            'id', // Foreign key on contracts table
            'id', // Foreign key on requests table
            'contract_id', // Local key on cancellation_requests table
            'request_id' // Local key on contracts table
        );
    }
}
