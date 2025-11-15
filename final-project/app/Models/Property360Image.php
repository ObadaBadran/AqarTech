<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Property360Image extends Model
{

    protected $table = 'property_360_images';
    protected $fillable = ['property_id', 'image_path'];
      protected $appends = ['image_url'];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function getImageUrlAttribute()
    {
        return asset('storage/360/' . $this->image_path);
    }
}

