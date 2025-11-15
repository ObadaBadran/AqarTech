<?php

namespace App\Repositories;

use App\Models\Request;

class RequestRepository
{
   public function all()
{
    return Request::with(['property:id,name', 'customer.user:id,name'])->get();
}

    public function getByPropertyId($propertyId)
{
    $requests = Request::with(['customer.user'])
        ->where('property_id', $propertyId)
        ->get();

    return $requests->map(function ($request) {
        return [
            'id' => $request->id,
            'request_type' => $request->request_type,
            'status' => $request->status,
            'user_name' => $request->customer && $request->customer->user 
                            ? $request->customer->user->name 
                            : null,
        ];
    });
}

    public function getByCustomerAndProperty($customerId, $propertyId)
    {
    return Request::where('customer_id', $customerId)
                  ->where('property_id', $propertyId)
                  ->get();
    }

    public function getByCustomerAndPropertySingle($customerId, $propertyId)
{
    return Request::where('customer_id', $customerId)
                  ->where('property_id', $propertyId)
                  ->first();
}

    public function find($id)
{
    return Request::with(['property:id,name', 'customer.user:id,name'])->findOrFail($id);
}

    public function create(array $data)
    {
        return Request::create($data);
    }

    public function update(Request $request, array $data)
    {
        $request->update($data);
        return $request;
    }

    public function delete(Request $request)
    {
        return $request->delete();
    }

    public function getByCustomerId($customerId)
   {
    return Request::where('customer_id', $customerId)->get();
   }

   // حذف طلب زبون لعقار معين
public function deleteByCustomerAndProperty($customerId, $propertyId)
{
    $request = Request::where('customer_id', $customerId)
                      ->where('property_id', $propertyId)
                      ->first();

    if ($request) {
        return $request->delete();
    }

    return false;
}

public function getByIdCustomerAndProperty($id, $customerId, $propertyId)
{
    return Request::where('id', $id)
        ->where('customer_id', $customerId)
        ->where('property_id', $propertyId)
        ->first();
}

public function getByIdAndProperty($id, $propertyId)
{
    $request = Request::with(['customer.user'])
        ->where('id', $id)
        ->where('property_id', $propertyId)
        ->first();

    if (!$request) {
        return null;
    }

    return [
        'id' => $request->id,
        'request_type' => $request->request_type,
        'status' => $request->status,
        'user_name' => $request->customer && $request->customer->user 
                        ? $request->customer->user->name 
                        : null,
    ];
}

public function getAllForAdmin()
{
    $requests = Request::with(['property', 'customer.user'])->get();

    return $requests->map(function ($request) {
        return [
            'id' => $request->id,
            'request_type' => $request->request_type,
            'status' => $request->status,
            'property_name' => $request->property ? $request->property->name : null,
            'user_name' => $request->customer && $request->customer->user 
                            ? $request->customer->user->name 
                            : null,
        ];
    });
}

}