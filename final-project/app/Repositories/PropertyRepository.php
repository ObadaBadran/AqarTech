<?php 

namespace App\Repositories;

use App\Models\Property;

class PropertyRepository
{
    public function all()
    {
        return Property::all();
    }

    public function getByStatus($status)
    {
    return Property::where('status', $status)->get();
    }

    public function find($id)
    {
        return Property::findOrFail($id);
    }

    public function create(array $data)
    {
        return Property::create($data);
    }

    public function update(Property $property,array $data)
    {
        $property->update($data);
        return $property;
    }

    public function delete(Property $property)
    {
        return $property->delete();
    }
}