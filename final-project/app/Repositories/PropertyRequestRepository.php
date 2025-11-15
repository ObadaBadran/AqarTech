<?php

namespace App\Repositories;

use App\Models\PropertyRequest;

class PropertyRequestRepository 
{
    public function store(array $data)
    {
        return PropertyRequest::create($data);
    }

    public function update(array $data,PropertyRequest $props){
        $props->update($data);
        return $props;
    }

    public function delete(PropertyRequest $props){
       return $props->delete();
    }

    public function getAll()
    {
        return PropertyRequest::with(['customer.user', 'customer'])->latest()->get();
    }

    public function get($customerId){
        return PropertyRequest::where('customer_id',$customerId)->get();
    }

    public function getById($id)
    {
        return PropertyRequest::with(['customer.user', 'customer'])->findOrFail($id);
    }

    public function getMyRequests($customerId)
{
    return PropertyRequest::with(['customer.user', 'customer'])
        ->where('customer_id', $customerId)
        ->latest()
        ->get();
}
} 