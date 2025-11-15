<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyImage extends Model
{
    protected $table = 'property_images';

    protected $fillable = ['property_id', 'image_path'];

    protected $appends = ['image_url'];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function getImageUrlAttribute()
    {
        // الرابط النهائي للصورة من مجلد images
        return asset('storage/images/' . $this->image_path);
    }
}
