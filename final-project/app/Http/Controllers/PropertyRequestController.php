<?php

namespace App\Http\Controllers;

use App\Services\PropertyRequestService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Services\FirebaseService;

class PropertyRequestController extends Controller
{
    protected $service;

    public function __construct(PropertyRequestService $service)
    {
        $this->service = $service;
    }

    // عرض كل الطلبات
    public function index()
    {
        $requests = $this->service->getAllProps();
        return response()->json([
            'status' => true,
            'data' => $requests
        ]);
    }

    public function getRequestsByCustomer($customerId)
{
    $requests = $this->service->getMy($customerId);

    if ($requests->isEmpty()) {
        return response()->json(['message' => 'No requests found for this customer.'], 404);
    }

    return response()->json([
        'status' => true,
        'customer_id' => $customerId,
        'data' => $requests
    ]);
}

    public function getCustomerRequest(){
         $customer = auth()->user()->customer;
          if (!$customer) {
            return response()->json(['message' => 'Customer not found.'], 404);
        }

         $requests = $this->service->getMy($customer->id);
          return response()->json([
            'status' => true,
            'data' => $requests
        ]);
    }

    // عرض طلب واحد
    public function show($id)
    {
        $request = $this->service->getById($id);
        return response()->json([
            'status' => true,
            'data' => $request
        ]);
    }

    // إنشاء طلب جديد
   public function store(Request $request)
{
    $validated = $request->validate([
        'location' => 'required|string|max:255',
        'area' => 'required|numeric',
        'rooms' => 'required|integer',
        'floor' => 'nullable|integer',
        'price' => 'required|numeric',
        'type' => 'required|string|max:100',
        'deal_type'       => 'required|string|max:50',
        'phone' => 'required|string|max:20',
    ]);

    // أضف customer_id من المستخدم المصادق عليه
    $validated['customer_id'] = auth()->user()->customer->id; // أو auth()->user()->id

    $created = $this->service->addPropertyRequest($validated);

    return response()->json([
        'status' => true,
        'message' => 'تم تقديم الطلب بنجاح',
        'data' => $created
    ], 201);
}

    // تحديث طلب
   public function update(Request $request, $id)
{
    $validated = $request->validate([
        'location' => 'sometimes|string|max:255',
        'area' => 'sometimes|numeric',
        'rooms' => 'sometimes|integer',
        'floor' => 'nullable|integer',
        'price' => 'sometimes|numeric',
        'type' => 'sometimes|string|max:100',
        'deal_type'       => 'required|string|max:50',
        'phone' => 'sometimes|string|max:20',
    ]);

    // 🔒 تحقق أن الطلب يخص المستخدم الحالي
    $requestModel = $this->service->getById($id);

    if ($requestModel->customer_id !== auth()->user()->customer->id) {
        return response()->json([
            'status' => false,
            'message' => 'ليس لديك صلاحية لتعديل هذا الطلب',
        ], 403);
    }

    $updated = $this->service->updatePropertyRequest($validated, $id);

    return response()->json([
        'status' => true,
        'message' => 'تم تحديث الطلب',
        'data' => $updated
    ]);
}

    // حذف طلب
    public function destroy($id)
    {
        $this->service->deletePropertyRequest($id);

        return response()->json([
            'status' => true,
            'message' => 'تم حذف الطلب'
        ]);
    }
}

