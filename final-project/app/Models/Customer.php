<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = ['user_id'];

   public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}

    public function requests()
{
    return $this->hasMany(Request::class);
}

public function appointments()
{
    return $this->belongsToMany(Appointment::class, 'appointment_customer');
}

  public function favoriteProperties()
    {
        return $this->belongsToMany(Property::class, 'favorites')->withTimestamps();
    }
    
public function cancellationRequests()
{
    return $this->hasMany(CancellationRequest::class, 'customer_id');
}

// إضافة علاقة مع PropertyRequest
public function propertyRequests()
{
    return $this->hasMany(PropertyRequest::class);
}

// إضافة علاقة مع تفضيلات الاقتراحات الذكية
public function preferences()
{
    return $this->hasOne(CustomerPreference::class);
}
}
