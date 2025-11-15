<?php

namespace App\Repositories;

use App\Models\PropertyImage;

class PropertyImageRepository
{
    public function create(array $data)
    {
        return PropertyImage::create($data);
    }

    public function delete($id)
    {
        $image = PropertyImage::findOrFail($id);
        return $image->delete();
    }

    public function getByProperty($propertyId)
    {
        return PropertyImage::where('property_id', $propertyId)->get();
    }
}
