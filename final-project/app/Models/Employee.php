<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Employee extends Model
{
    protected $fillable = [
        'user_id',
        'phone_number',
        'role', 
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'employee_id');
    }

    // إضافة علاقة للحصول على توكنات الأجهزة
    public function deviceTokens()
    {
        return $this->hasManyThrough(DeviceToken::class, User::class, 'id', 'user_id', 'user_id');
    }
}
