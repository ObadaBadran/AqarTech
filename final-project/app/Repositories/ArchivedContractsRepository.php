<?php

namespace App\Repositories;

use App\Models\ArchivedContract;

class ArchivedContractsRepository
{
    public function create(array $data): ArchivedContract
    {
        return ArchivedContract::create($data);
    }

    public function getAll()
    {
        return ArchivedContract::with('contract')->get();
    }

    public function find($id): ?ArchivedContract
    {
        return ArchivedContract::find($id);
    }

    public function delete($id): bool
    {
        $archivedContract = ArchivedContract::find($id);
        if ($archivedContract) {
            return $archivedContract->delete();
        }
        return false;
    }

     public function getAllActiveArchivedContracts()
    {
        return ArchivedContract::whereHas('contract', function ($q) {
            $q->where('status', 'approved')
              ->whereHas('request', function ($rq) {
                  $rq->where('request_type', 'rent');
              });
        })->with('contract.request.customer')->get();
    }

    public function getAllFinishedArchivedContracts()
    {
        return ArchivedContract::whereHas('contract', function ($q) {
            $q->whereHas('request', function ($rq) {
                $rq->where('request_type', 'buy');
            });
        })->with('contract.request.customer')->get();
    }

    public function getActiveArchivedContractsByCustomer($customerId)
    {
        // عقود موقعة من نوع rent وتُعتبر جارية (نفترض أن العقد الأصلي status = approved)
        return ArchivedContract::whereHas('contract', function ($q) use ($customerId) {
            $q->where('status', 'approved')
              ->whereHas('request', function ($rq) use ($customerId) {
                  $rq->where('customer_id', $customerId)
                     ->where('request_type', 'rent');
              });
        })->with('contract.request.customer')->get();
    }

    public function getFinishedArchivedContractsByCustomer($customerId)
    {
        // عقود موقعة من نوع buy (منتهية)
        return ArchivedContract::whereHas('contract', function ($q) use ($customerId) {
            $q->whereHas('request', function ($rq) use ($customerId) {
                $rq->where('customer_id', $customerId)
                   ->where('request_type', 'buy');
            });
        })->with('contract.request.customer')->get();
    }
}

