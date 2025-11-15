<?php


namespace App\Services;

use App\Repositories\Property360ImageRepository;
use Illuminate\Support\Facades\Storage;

class Property360ImageService
{
    protected $repo;

    public function __construct(Property360ImageRepository $repo)
    {
        $this->repo = $repo;
    }

    public function uploadImage($propertyId, $file)
    {
        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('public/360', $filename);

        return $this->repo->create([
            'property_id' => $propertyId,
            'image_path' => $filename
        ]);
    }

    public function getImages($propertyId)
    {
        return $this->repo->getByPropertyId($propertyId);
    }

    public function deleteImage($id)
    {
        $image = \App\Models\Property360Image::findOrFail($id);

        // حذف من التخزين
        Storage::delete('public/360/' . $image->image_path);

        return $this->repo->delete($id);
    }
}
