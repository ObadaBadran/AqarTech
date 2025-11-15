<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contract extends Model
{
    use HasFactory;

  protected $fillable = [
        'request_id',
        'contract_file',
        'status',
        'complaint',
    ];

    protected $casts = [
    'request_id' => 'integer',
];

   
    public function request()
    {
        return $this->belongsTo(Request::class);
    }
    public function cancellationRequests()
    {
    return $this->hasMany(CancellationRequest::class, 'contract_id');
    }
    public function archivedContract()
    {
    return $this->hasOne(ArchivedContract::class);
    }
}