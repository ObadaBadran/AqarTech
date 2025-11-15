<?php

namespace App\Services;

use App\Repositories\OfferRepository;
use App\Models\Property;
use App\Models\Offer;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class OfferService
{
    protected $repo;

    public function __construct(OfferRepository $repo)
    {
        $this->repo = $repo;
    }

     public function createOffer(int $propertyId, float $offerPrice): Offer
    {
        return $this->repo->create($propertyId, $offerPrice);
    }

   public function updateOffer(array $data, int $id)
{
    $offer = $this->repo->find($id);
    $this->repo->update($offer, ['offer_price' => $data['offer_price']]);
    return $offer->fresh(); 
}

    public function deleteOffer(int $id)
    {
        $offer = $this->repo->find($id);
        return $this->repo->delete($offer);
    }

    public function getOffer(int $id)
    {
        return $this->repo->find($id);
    }

    public function getAllOffers()
    {
        return $this->repo->all();
    }
}