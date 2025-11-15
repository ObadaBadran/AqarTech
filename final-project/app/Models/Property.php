<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    protected $fillable = [
        'name',
        'location', 
        'area', 
        'rooms', 'floor',
        'price',
        'type', 'ownership_pdf',
        'status', 'image',
        'deal_type'
    ];
    protected $casts = [
    'price' => 'float', 
    'area' => 'float',
    'rooms' => 'integer',
    'floor' => 'integer',
];

    public function getImageUrlAttribute()
    {
        return $this->image ? asset('storage/images/' . $this->image) : null;
    }

    public function getOwnershipPdfUrlAttribute()
    {
        return $this->ownership_pdf ? asset('storage/pdfs/' . $this->ownership_pdf) : null;
    }
    
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function requests()
    {
    return $this->hasMany(Request::class);
    }

  public function favoritedByCustomers()
    {
        return $this->belongsToMany(Customer::class, 'favorites')->withTimestamps();
    }

    public function images360()
   {
    return $this->hasMany(Property360Image::class);
   }
   public function views()
   {
    return $this->hasMany(\App\Models\PropertyView::class);
   }

   public function images()
   {
    return $this->hasMany(\App\Models\PropertyImage::class);
   }


}
