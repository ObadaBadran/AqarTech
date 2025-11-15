<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\PropertyImageService;

class PropertyImageController extends Controller
{
    protected $service;

    public function __construct(PropertyImageService $service)
    {
        $this->service = $service;
    }

    // إضافة صورة لعقار
    public function store(Request $request, $propertyId)
    {
        $request->validate([
            'image' => 'required|image|max:2048',
        ]);

        $image = $this->service->addImage($propertyId, $request->file('image'));

        return response()->json([
            'message' => 'تمت إضافة الصورة بنجاح',
            'data' => $image
        ]);
    }

    // استعراض صور عقار
    public function index($propertyId)
    {
        $images = $this->service->getImages($propertyId);

        return response()->json($images);
    }

    // حذف صورة من عقار
    public function destroy($propertyId, $imageId)
    {
        $this->service->deleteImage($imageId);

        return response()->json(['message' => 'تم حذف الصورة بنجاح']);
    }
}
