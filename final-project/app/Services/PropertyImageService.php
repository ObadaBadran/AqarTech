<?php

namespace App\Services;

use App\Repositories\PropertyImageRepository;

class PropertyImageService
{
    protected $repo;

    public function __construct(PropertyImageRepository $repo)
    {
        $this->repo = $repo;
    }

    public function addImage($propertyId, $file)
    {
        $path = $file->store('images', 'public');

        return $this->repo->create([
            'property_id' => $propertyId,
            'image_path' => basename($path)
        ]);
    }

    public function deleteImage($imageId)
    {
        return $this->repo->delete($imageId);
    }

    public function getImages($propertyId)
    {
        return $this->repo->getByProperty($propertyId);
    }
}
