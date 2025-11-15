<?php

namespace App\Repositories;

use App\Models\Property;
use App\Models\Offer;

class OfferRepository
{
   public function create(int $propertyId, float $offerPrice): Offer
    {
        $property = Property::findOrFail($propertyId);

        return Offer::create([
            'property_id'    => $propertyId,
            'offer_price'    => $offerPrice,
            'original_price' => $property->price, 
        ]);
    }


    public function update(Offer $offer, array $data): bool
    {
        return $offer->update($data);
    }

    public function delete(Offer $offer): bool
    {
        return $offer->delete();
    }

    public function find(int $id): ?Offer
    {
        return Offer::with('property')->findOrFail($id);
    }

    public function all()
    {
        return Offer::with('property')->get();
    }
}
