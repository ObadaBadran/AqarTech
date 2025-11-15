<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AdvertisementServices;

class AdvertisementController extends Controller
{
    protected $service;

    public function __construct(AdvertisementServices $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $ads = $this->service->getAll();
        return response()->json([
            'message' => 'Advertisements shown successfully',
            'data' => $ads
        ]);
    }

    public function show($id)
    {
        try {
        $ads = $this->service->getById($id);
        return response()->json([
            'message' => 'Advertisements shown successfully',
            'data' => $ads
        ]);

    } catch (ModelNotFoundException $e) {
        return response()->json([
            'status' => false,
            'message' => 'Employee not found'
        ], 404);
    }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'content' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048', 
        ]);

        $ad = $this->service->create($validated);
        return response()->json($ad, 201);
    }

    public function update(Request $request, $id)
    {
      
        $validated = $request->validate([
            'content' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048', 
        ]);
        
        $ad = $this->service->update($id, $validated);
        return response()->json($ad);
    }

    public function destroy($id)
    {
        $this->service->delete($id);
        return response()->json(['message' => 'Deleted successfully']);
    }
    
}
