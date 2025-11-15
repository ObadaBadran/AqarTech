<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Property;
use App\Repositories\FavoriteRepository;

class FavoriteService
{
    protected $favoriteRepository;

    public function __construct(FavoriteRepository $favoriteRepository)
    {
        $this->favoriteRepository = $favoriteRepository;
    }

    public function addToFavorites(Customer $customer, $propertyId)
    {
        Property::findOrFail($propertyId);
        return $this->favoriteRepository->addToFavorites($customer, $propertyId);
    }

    public function removeFromFavorites(Customer $customer, $propertyId)
    {
        Property::findOrFail($propertyId);
        $this->favoriteRepository->removeFromFavorites($customer, $propertyId);
    }

    public function listFavorites(Customer $customer)
    {
        return $this->favoriteRepository->getFavorites($customer);
    }
}

