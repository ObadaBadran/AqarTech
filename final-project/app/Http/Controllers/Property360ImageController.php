<?php

// app/Http/Controllers/Property360ImageController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Property360ImageService;

class Property360ImageController extends Controller
{
    protected $service;

    public function __construct(Property360ImageService $service)
    {
        $this->service = $service;
    }

    public function upload(Request $request, $propertyId)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg|max:4096'
        ]);

        $image = $this->service->uploadImage($propertyId, $request->file('image'));

        return response()->json(['message' => 'تم رفع الصورة بنجاح', 'image' => $image]);
    }

    public function list($propertyId)
    {
        $images = $this->service->getImages($propertyId);
        return response()->json($images);
    }

    public function delete($id)
    {
        $this->service->deleteImage($id);
        return response()->json(['message' => 'تم حذف الصورة بنجاح']);
    }
}

