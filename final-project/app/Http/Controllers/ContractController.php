<?php

namespace App\Http\Controllers;

use App\Services\ContractService;
use Illuminate\Http\Request;
use App\Models\Contract;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ContractController extends Controller
{
    protected $contractService;

    public function __construct(ContractService $contractService)
    {
        $this->contractService = $contractService;
    }

    // رفع عقد جديد على طلب
    public function uploadContract(Request $request, $requestId)
    {
        $validator = Validator::make($request->all(), [
            'contract_file' => 'required|file|mimes:pdf|max:10240', // 10MB max
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // تحقق من وجود عقد سابق لنفس الطلب واحذفه (أو استبدله)
        $existingContract = $this->contractService->getContractByRequestId($requestId);
        if ($existingContract) {
            // حذف الملف القديم من التخزين
            Storage::delete($existingContract->contract_file);
            // حذف السجل القديم
            $this->contractService->deleteContract($existingContract->id);
        }

        // رفع الملف الجديد
        //$path = $request->file('contract_file')->store('contracts');
        $path = $request->file('contract_file')->store('contracts', 'public');
         $publicPath = Storage::url($path);

        // إنشاء العقد
        $contract = $this->contractService->createContract([
            'request_id' => $requestId,
            'contract_file' => $publicPath,
            'status' => 'pending',
        ]);

        // الإشعار سيتم إرساله تلقائياً من ContractService

        return response()->json([
            'message' => 'تم رفع العقد بنجاح',
            'contract' => $contract,
        ], 201);
    }

    // حذف العقد
    public function deleteContract($id)
    {
        try {
            $contract = $this->contractService->getContractById($id);
            Storage::delete($contract->contract_file);
            $this->contractService->deleteContract($id);

            return response()->json(['message' => 'تم حذف العقد بنجاح']);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'العقد غير موجود'], 404);
        }
    }

    // استعراض كل العقود
    public function index()
    {
        $contracts = $this->contractService->getAllContracts();
        return response()->json($contracts);
    }

    // موافقة أو رفض العقد من قبل الزبون
   public function updateStatus(Request $request, $id)
{
    $validator = Validator::make($request->all(), [
        'status' => 'required|in:approved,rejected',
        'complaint' => 'nullable|string|max:1000',
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    try {
        $contract = $this->contractService->updateStatusWithDependencies($id, $request->status, $request->complaint);

        return response()->json([
            'message' => 'تم تحديث حالة العقد بنجاح',
            'contract' => $contract,
        ]);
    } catch (ModelNotFoundException $e) {
        return response()->json(['message' => 'العقد غير موجود'], 404);
    } catch (\Exception $e) {
        return response()->json(['message' => 'حدث خطأ أثناء التحديث'], 500);
    }
}


     // زبون - عقود جارية
    public function myActiveContracts()
    {
        $customerId = auth()->user()->customer->id;
        $contracts = $this->contractService->getCustomerActiveContracts($customerId);
        return response()->json($contracts);
    }

    // زبون - عقود منتهية
    public function myFinishedContracts()
    {
        $customerId = auth()->user()->customer->id;
        $contracts = $this->contractService->getCustomerFinishedContracts($customerId);
        return response()->json($contracts);
    }

    // موظف - جميع العقود الجارية
    public function allActiveContracts()
    {
        $contracts = $this->contractService->getAllActiveContracts();
        return response()->json($contracts, 200, [
    'Content-Type' => 'application/json'
]);
    }

    // موظف - جميع العقود المنتهية
    public function allFinishedContracts()
    {
        $contracts = $this->contractService->getAllFinishedContracts();
        return response()->json($contracts);
    }

    public function showByRequestId(Request $request, $requestId)
{
    $user = auth()->user();

    // جلب العقد المرتبط بالطلب
    $contract = Contract::where('request_id', $requestId)->with('request.customer.user')->first();

    if (!$contract) {
        return response()->json(['message' => 'العقد غير موجود لهذا الطلب'], 404);
    }

    // صلاحيات: الزبون صاحب الطلب أو الموظف أو الأدمن فقط
    $isCustomerOwner = $user->role === 'customer' && $contract->request->customer->user_id === $user->id;
    $isEmployeeOrAdmin = in_array($user->role, ['employee', 'admin']);

    if (!$isCustomerOwner && !$isEmployeeOrAdmin) {
        return response()->json(['message' => 'غير مسموح لك بالوصول إلى هذا العقد'], 403);
    }

    return response()->json(['contract' => $contract]);
}

//جلب الشكاوي
public function getComplaintForContract($id)
{
    $contract = $this->contractService->getComplaintByContractId($id);

    if (!$contract) {
        return response()->json(['message' => 'العقد غير موجود أو لا يحتوي على شكوى'], 404);
    }

    return response()->json([
        'contract_id' => $contract->id,
        'customer_name' => optional($contract->request->customer->user)->name,
        'complaint' => $contract->complaint
    ]);
}
}
