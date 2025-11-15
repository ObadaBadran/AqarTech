<?php

namespace App\Services;

use App\Repositories\ArchivedContractsRepository;
use Illuminate\Support\Facades\Storage;

class ArchivedContractService
{
    protected $repository;

    public function __construct(ArchivedContractsRepository $repository)
    {
        $this->repository = $repository;
    }

    public function findArchivedByContractId($contractId)
   {
    return $this->repository->find($contractId);
   }

    public function archiveContract($contractId, $file)
    {
        // تحقق من وجود العقد
        if (!\App\Models\Contract::find($contractId)) {
            abort(404, 'Contract not found');
        }

        $fileName = time() . '_' . $file->getClientOriginalName();
        $file->storeAs('public/ArchivedContract', $fileName);

        return $this->repository->create([
            'contract_id' => $contractId,
            'signed_contract_file' => $fileName,
            'archived_at' => now(),
        ]);
    }

    public function listArchivedContracts()
    {
        return $this->repository->getAll();
    }

    public function deleteArchivedContract($id)
    {
        $contract = $this->repository->find($id);

        if ($contract) {
            Storage::delete('public/ArchivedContract/' . $contract->signed_contract_file);
            return $this->repository->delete($id);
        }

        return false;
    }

     public function listAllActive()
    {
        return $this->repository->getAllActiveArchivedContracts();
    }

    public function listAllFinished()
    {
        return $this->repository->getAllFinishedArchivedContracts();
    }

    public function listActiveByCustomer($customerId)
    {
        return $this->repository->getActiveArchivedContractsByCustomer($customerId);
    }

    public function listFinishedByCustomer($customerId)
    {
        return $this->repository->getFinishedArchivedContractsByCustomer($customerId);
    }
}
