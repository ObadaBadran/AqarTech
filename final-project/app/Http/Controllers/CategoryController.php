<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\CategoryService;

class CategoryController extends Controller
{
    protected $service;

    public function __construct(CategoryService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $category = $this->service->getAll();
        return response()->json([
            'message' => 'Advertisements shown successfully',
            'data' => $category
        ]);
    }

    public function show($id)
    {
        try {
        $category = $this->service->getById($id);
        return response()->json([
            'message' => 'Advertisements shown successfully',
            'data' => $category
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
            'name' => 'required|string'
        ]);

        $category = $this->service->createCategory($validated);
        return response()->json($category, 201);
    }

    public function update(Request $request, $id)
    {
      
        $validated = $request->validate([
            'name' => 'required|string'
        ]);
        
        $category = $this->service->update($id, $validated);
        return response()->json($category);
    }

    public function destroy($id)
    {
        $this->service->delete($id);
        return response()->json(['message' => 'Deleted successfully']);
    }

}
