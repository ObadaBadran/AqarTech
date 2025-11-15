<?php

namespace App\Repositories;

use App\Models\Contract;

class ContractRepository
{
    public function create(array $data): Contract
    {
        return Contract::create($data);
    }

    public function update(Contract $contract, array $data): bool
    {
        return $contract->update($data);
    }

    public function delete(Contract $contract): bool
    {
        return $contract->delete();
    }

    public function find(int $id): ?Contract
    {
        return Contract::find($id);
    }

    public function all()
    {
        return Contract::with('request')->get();
    }

    public function getByRequestId(int $requestId)
    {
        return Contract::where('request_id', $requestId)->first();
    }

    //  جلب العقود الجارية للزبون (من نوع rent)
    public function getActiveContractsByCustomer($customerId)
{
    return Contract::where('status', 'approved') // ✅ عقود مقبولة فقط
        ->whereHas('request', function ($query) use ($customerId) {
            $query->where('customer_id', $customerId)
                  ->where('request_type', 'rent');
        })
        ->with('request')
        ->get();
}


    //  جلب العقود المنتهية للزبون (من نوع buy)
    public function getFinishedContractsByCustomer($customerId)
    {
        return Contract::whereHas('request', function ($query) use ($customerId) {
            $query->where('customer_id', $customerId)
                  ->where('request_type', 'buy');
        })->with('request')->get();
    }

    // كل العقود الجارية لجميع المستخدمين
    public function getAllActiveContracts()
    {
        return Contract::whereHas('request', function ($query) {
            $query->where('request_type', 'rent');
        })->with('request.customer')->get();
    }

    
    public function getAllFinishedContracts()
    {
        return Contract::whereHas('request', function ($query) {
            $query->where('request_type', 'buy');
        })->with('request.customer')->get();
    }

   public function getComplaintByContractId(int $id)
{
    return Contract::where('id', $id)
        ->whereNotNull('complaint')
        ->with('request.customer.user')
        ->first();
}
}
