<?php

namespace App\Repositories;

use App\Models\Customer;
use App\Models\Property;

class FavoriteRepository
{
    public function addToFavorites(Customer $customer, $propertyId)
    {
        $customer->favoriteProperties()->syncWithoutDetaching([$propertyId]);
        return $customer->favoriteProperties()->find($propertyId);
    }

    public function removeFromFavorites(Customer $customer, $propertyId)
    {
        $customer->favoriteProperties()->detach($propertyId);
    }

    public function getFavorites(Customer $customer)
    {
        return $customer->favoriteProperties()->get();
    }
}
