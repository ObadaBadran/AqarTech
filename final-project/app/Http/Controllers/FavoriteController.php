<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\FavoriteService;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{
    protected $favoriteService;

    public function __construct(FavoriteService $favoriteService)
    {
        $this->favoriteService = $favoriteService;
    }

    public function add($propertyId)
    {
        $user = Auth::user();
        $customer = $user->customer;

        if (!$customer) {
            return response()->json(['error' => 'Customer profile not found'], 404);
        }

        $property = $this->favoriteService->addToFavorites($customer, $propertyId);
        return response()->json(['message' => 'Property added to favorites', 'property' => $property]);
    }

    public function remove($propertyId)
    {
        $user = Auth::user();
        $customer = $user->customer;

        if (!$customer) {
            return response()->json(['error' => 'Customer profile not found'], 404);
        }

        $this->favoriteService->removeFromFavorites($customer, $propertyId);
        return response()->json(['message' => 'Property removed from favorites']);
    }

    public function list()
    {
        $user = Auth::user();
        $customer = $user->customer;

        if (!$customer) {
            return response()->json(['error' => 'Customer profile not found'], 404);
        }

        $favorites = $this->favoriteService->listFavorites($customer);
        return response()->json($favorites);
    }
}
