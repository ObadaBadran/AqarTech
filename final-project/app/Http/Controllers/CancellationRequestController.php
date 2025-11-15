<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\CancellationRequestService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
class CancellationRequestController extends Controller
{
    protected $service;

    public function __construct(CancellationRequestService $service)
    {
        $this->service = $service;
    }

    // تقديم طلب إلغاء عقد من قبل الزبون
    public function store(Request $request, $contractId)
    {
        $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $customerId = auth()->user()->customer->id;

        $cancellation = $this->service->requestCancellation($customerId, $contractId, $request->reason);

        return response()->json(['message' => 'تم تقديم طلب الإلغاء بنجاح', 'data' => $cancellation]);
    }

    // عرض الطلبات المعلقة (للإدارة)
    public function pending()
    {
        $pending = $this->service->getPending();
        return response()->json($pending);
    }

    // اتخاذ قرار (موافقة أو رفض)
    public function decision(Request $request, $id)
    {
       // dd(auth()->user()->role);
        $request->validate([
            'status' => 'required|in:approved,rejected'
        ]);

        $result = $this->service->handleDecision($id, $request->status);

        return response()->json(['message' => 'تمت معالجة الطلب', 'data' => $result]);
    }
}

