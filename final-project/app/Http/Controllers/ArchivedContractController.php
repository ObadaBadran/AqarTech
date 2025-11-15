<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ArchivedContractService;

class ArchivedContractController extends Controller
{
    protected $service;

    public function __construct(ArchivedContractService $service)
    {
        $this->service = $service;
    }

    public function showByContractId($contractId)
{
    $archivedContract = $this->service->findArchivedByContractId($contractId);

    if (!$archivedContract) {
        return response()->json(['message' => 'Archived contract not found'], 404);
    }

    return response()->json($archivedContract);
}


    public function index()
    {
        $contracts = $this->service->listArchivedContracts();
        return response()->json($contracts);
    }

     public function store(Request $request, $contract_id)
    {
        $request->validate([
            'signed_contract_file' => 'required|file|mimes:pdf,docx,jpg,png|max:2048',
        ]);

        $archived = $this->service->archiveContract($contract_id, $request->file('signed_contract_file'));

        return response()->json($archived, 201);
    }

    public function destroy($id)
    {
        $deleted = $this->service->deleteArchivedContract($id);

        if ($deleted) {
            return response()->json(['message' => 'Archived contract deleted successfully.']);
        }

        return response()->json(['message' => 'Archived contract not found.'], 404);
    }

    public function allActiveArchivedContracts()
    {
        $contracts = $this->service->listAllActive();
        return response()->json($contracts);
    }

    // موظف - كل العقود المؤرشفة المنتهية
    public function allFinishedArchivedContracts()
    {
        $contracts = $this->service->listAllFinished();
        return response()->json($contracts);
    }

     // زبون - عقود مؤرشفة جارية
    public function myActiveArchivedContracts()
    {
        $customerId = auth()->user()->customer->id;
        $contracts = $this->service->listActiveByCustomer($customerId);
        return response()->json($contracts);
    }

    // زبون - عقود مؤرشفة منتهية
    public function myFinishedArchivedContracts()
    {
        $customerId = auth()->user()->customer->id;
        $contracts = $this->service->listFinishedByCustomer($customerId);
        return response()->json($contracts);
    }
}
