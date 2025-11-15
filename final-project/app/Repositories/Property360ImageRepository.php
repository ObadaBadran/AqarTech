<?php

namespace App\Repositories;

use App\Models\Property360Image;

class Property360ImageRepository
{
    public function create(array $data)
    {
        return Property360Image::create($data);
    }

    public function getByPropertyId($propertyId)
    {
        return Property360Image::where('property_id', $propertyId)->get();
    }

    public function delete($id)
    {
        $image = Property360Image::findOrFail($id);
        return $image->delete();
    }
}
