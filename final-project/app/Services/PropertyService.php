<?php

namespace App\Services;

use App\Repositories\PropertyRepository;

class PropertyService
{
    protected $propertyRepo;

    public function __construct(PropertyRepository $propertyRepo)
    {
        $this->propertyRepo = $propertyRepo;
    }

    public function getAllProperties()
{
    $properties = $this->propertyRepo->all();

    foreach ($properties as $property) {
        $property->image = $property->image ? asset('storage/images/' . $property->image) : null;
        $property->ownership_pdf = $property->ownership_pdf ? asset('storage/pdfs/' . $property->ownership_pdf) : null;

     
        $property->view_count = $property->views()->count();
    }

    return $properties;
}

 public function getPropertiesByStatus(string $status)
{
    $properties = $this->propertyRepo->getByStatus($status);

    foreach ($properties as $property) {
        $property->image = $property->image ? asset('storage/images/' . $property->image) : null;
        $property->ownership_pdf = $property->ownership_pdf ? asset('storage/pdfs/' . $property->ownership_pdf) : null;
        $property->view_count = $property->views()->count();
    }

    return $properties;
}


public function getPropertyById($id)
{
    $property = $this->propertyRepo->find($id);

    if ($property) {
        $property->image = $property->image ? asset('storage/images/' . $property->image) : null;
        $property->ownership_pdf = $property->ownership_pdf ? asset('storage/pdfs/' . $property->ownership_pdf) : null;
    }

    return $property;
}

   public function createProperty(array $data)
{
    if (isset($data['image'])) {
        $data['image'] = $this->saveImage($data['image'], 'images');
    }

    if (isset($data['ownership_pdf'])) {
        $data['ownership_pdf'] = $this->saveImage($data['ownership_pdf'], 'pdfs');
    }

    $property = $this->propertyRepo->create($data);

    // تعديل مسارات الصور والملفات لتكون روابط URL كاملة
    if ($property) {
        $property->image = $property->image ? asset('storage/images/' . $property->image) : null;
        $property->ownership_pdf = $property->ownership_pdf ? asset('storage/pdfs/' . $property->ownership_pdf) : null;
    }

    return $property;
}

    public function updateProperty($id, array $data)
{
    $property = $this->propertyRepo->find($id);

    if (isset($data['image'])) {
        $data['image'] = $this->saveImage($data['image'], 'images');
    }

    if (isset($data['ownership_pdf'])) {
        $data['ownership_pdf'] = $this->saveImage($data['ownership_pdf'], 'pdfs');
    }

    $updatedProperty = $this->propertyRepo->update($property, $data);

    // تعديل مسارات الصور والملفات لتكون روابط URL كاملة
    if ($updatedProperty) {
        $updatedProperty->image = $updatedProperty->image ? asset('storage/images/' . $updatedProperty->image) : null;
        $updatedProperty->ownership_pdf = $updatedProperty->ownership_pdf ? asset('storage/pdfs/' . $updatedProperty->ownership_pdf) : null;
    }

    return $updatedProperty;
}

    public function deleteProperty($id)
    {
        $property = $this->propertyRepo->find($id);
        return $this->propertyRepo->delete($property);
    }

    private function saveImage($file, $folder)
    {
        $filename = time() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('public/' . $folder, $filename);
        return $filename; // نرجع اسم الملف فقط بدون المسار الكامل
    }
}
