<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OfferService;

class OfferController extends Controller
{
    protected $service;

    public function __construct(OfferService $service)
    {
        $this->service = $service;
    }

    public function store(Request $request, $propertyId)
    {
        $validated = $request->validate([
            'offer_price' => 'required|numeric|min:0',
        ]);

        $offer = $this->service->createOffer($propertyId, $validated['offer_price']);

        return response()->json([
            'message' => 'تمت إضافة العرض بنجاح',
            'data'    => $offer
        ], 201);
    }


    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'offer_price' => 'required|numeric|min:0',
        ]);

        $offer = $this->service->updateOffer($validated, $id);

        return response()->json(['message' => 'تم تحديث العرض بنجاح', 'data' => $offer]);
    }

    public function destroy($id)
    {
        $this->service->deleteOffer($id);

        return response()->json(['message' => 'تم حذف العرض بنجاح']);
    }

    public function index()
    {
        $offers = $this->service->getAllOffers();

        return response()->json(['data' => $offers]);
    }
}
