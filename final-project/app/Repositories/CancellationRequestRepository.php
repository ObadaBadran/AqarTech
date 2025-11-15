<?php

namespace App\Repositories;

use App\Models\CancellationRequest;

class CancellationRequestRepository
{
    public function create(array $data)
    {
        return CancellationRequest::create($data);
    }

    public function find($id)
{
    return CancellationRequest::with('contract')->findOrFail($id);
}

    public function update($id, array $data)
    {
        $request = $this->find($id);
        $request->update($data);
        return $request;
    }

    public function getPendingRequests()
    {
        return CancellationRequest::with('contract.request.customer')->where('status', 'pending')->get();
    }
}
