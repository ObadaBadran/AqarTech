<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
       'employee_id',
       'property_id',
       'appointment_time',
       'is_available'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    // العقار المرتبط بالموعد
    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    // الطلب المرتبط بالموعد
    public function request()
    {
        return $this->belongsTo(Request::class);
    }

    public function customer()
{
    return $this->belongsToMany(Customer::class, 'appointment_customer')
                ->withTimestamps();
}
}
