<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ArchivedContract extends Model
{
    use HasFactory;

    protected $fillable = [
        'contract_id',
        'signed_contract_file',
        'archived_at',
    ];

    protected $appends = ['file_url'];

    public $timestamps = false;

    public function contract()
    {
        return $this->belongsTo(Contract::class);
    }

    public function getFileUrlAttribute()
    {
        return asset('storage/ArchivedContract/' . $this->signed_contract_file);
    }
}
