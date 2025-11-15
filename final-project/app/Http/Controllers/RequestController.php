<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request as HttpRequest;
use App\Services\RequestService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Exception;

class RequestController extends Controller
{
    protected $requestServ;

    public function __construct(RequestService $requestServ)
    {
        $this->requestServ = $requestServ;
    }


    public function getRequestsByProperty($propertyId)
{
    $requests = $this->requestServ->getRequestsByPropertyId($propertyId);

    if ($requests->isEmpty()) {
        return response()->json([
            'message' => 'لا توجد طلبات لهذا العقار.',
            'data' => []
        ]);
    }

    return response()->json([
        'message' => 'تم جلب الطلبات الخاصة بالعقار بنجاح.',
        'data' => $requests
    ]);
}
// عرض طلبات الزبون لعقار معين
public function getMyRequestsForProperty($propertyId)
{
    $user = Auth::user();
    $customer = $user->customer;

    if (!$customer) {
        return response()->json(['message' => 'الزبون غير موجود'], 404);
    }

    $requests = $this->requestServ->getCustomerRequestsForProperty($customer->id, $propertyId);

    return response()->json([
        'message' => 'طلبات الزبون لهذا العقار',
        'data' => $requests
    ]);
}

    // موظف يعرض كل الطلبات
    public function index()
    {
        $requests = $this->requestServ->getAll();
        return response()->json([
            'message' => 'All requests shown successfully',
            'data' => $requests
        ]);
    }

    public function indexA()
    {
        $requests = $this->requestServ->indexAdmin();
        return response()->json([
            'message' => 'All requests shown successfully',
            'data' => $requests
        ]);
    }

    public function getSingleRequestByProperty($propertyId, $id)
{
    try {
        $request = $this->requestServ->getRequestByIdAndProperty($id, $propertyId);

        if (!$request) {
            return response()->json([
                'status' => false,
                'message' => 'الطلب غير موجود أو لا يخص هذا العقار',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'تم جلب الطلب بنجاح',
            'data' => $request
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'حدث خطأ أثناء جلب الطلب',
            'error' => $e->getMessage()
        ], 500);
    }
}
//اعادة طلبي على عقار معين طلب معين على عقار معين
    public function getMySingleRequestWithId($propertyId, $id)
{
    $user = Auth::user();
    $customer = $user->customer;

    if (!$customer) {
        return response()->json(['message' => 'الزبون غير موجود'], 404);
    }

    // ابحث عن الطلب بالمعرف والزبون والعقار
    $request = $this->requestServ->getRequestByIdAndCustomerAndProperty($id, $customer->id, $propertyId);

    if (!$request) {
        return response()->json(['message' => 'الطلب غير موجود أو لا يخص هذا العقار أو الزبون'], 404);
    }

    return response()->json([
        'message' => 'تم جلب الطلب بنجاح',
        'data' => $request
    ]);
}

//الزبون بجيب طلب معين من طلباتو

    public function getMyRequestById($id)
{
    $user = Auth::user();
    $customer = $user->customer;

    if (!$customer) {
        return response()->json(['message' => 'الزبون غير موجود'], 404);
    }

    $request = $this->requestServ->getById($id);

    if (!$request || $request->customer_id !== $customer->id) {
        return response()->json(['message' => 'الطلب غير موجود أو لا يخص هذا الزبون'], 403);
    }

    return response()->json([
        'message' => 'تم جلب الطلب بنجاح',
        'data' => $request
    ]);
}


    // موظف يعرض طلب معين
    public function show($id)
    {
        try {
            $request = $this->requestServ->getById($id);
            return response()->json([
                'message' => 'Request shown successfully',
                'data' => $request
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Request not found'
            ], 404);
        }
    }

  // زبون يضيف طلب
public function store(HttpRequest $request, $property_id)
{
    $validated = $request->validate([
        'request_type' => 'required|in:buy,rent,appointment',
        'status'       => 'in:pending,approved,rejected',
    ]);

    $user = Auth::user();
    $customer = $user->customer()->first();

    if (!$customer) {
        return response()->json([
            'status' => false,
            'message' => 'لا يوجد زبون مرتبط بالمستخدم الحالي'
        ], 400);
    }

    // التحقق من وجود العقار
    $property = \App\Models\Property::find($property_id);
    if (!$property) {
        return response()->json([
            'status' => false,
            'message' => 'العقار غير موجود'
        ], 404);
    }

    // ✅ التحقق من وجود طلب سابق لنفس العقار من نفس الزبون
    $existingRequest = $this->requestServ->getExistingRequest($customer->id, $property_id);

    if ($existingRequest) {
        return response()->json([
            'status' => false,
            'message' => 'لقد قمت بالفعل بإرسال طلب لهذا العقار. لا يمكنك إرسال أكثر من طلب إلا بعد حذف الطلب السابق.'
        ], 409);
    }

    $validated['customer_id'] = $customer->id;
    $validated['property_id'] = $property_id;

    $newRequest = $this->requestServ->createRequest($validated);

    return response()->json([
        'status' => true,
        'message' => 'تم إنشاء الطلب بنجاح',
        'data' => $newRequest
    ], 201);
}

   public function update(HttpRequest $request, $property_id, $id)
{
    $user = Auth::user();
    $existing = $this->requestServ->getById($id);

    // التحقق من وجود الطلب
    if (!$existing) {
        return response()->json(['message' => 'الطلب غير موجود'], 404);
    }

    // السماح للموظف بتعديل الحالة فقط
    if ($user->employee && $user->employee->role === 'Data_Entry') {
        $validated = $request->validate([
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $updatedRequest = $this->requestServ->updateRequest($id, ['status' => $validated['status']]);

        return response()->json([
            'status' => true,
            'message' => 'تم تعديل حالة الطلب بنجاح',
            'data' => $updatedRequest
        ]);
    }

    // السماح للزبون بتعديل نوع الطلب فقط إذا كان مالكًا
    $customer = $user->customer()->first();

    if (!$customer || $existing->customer_id !== $customer->id) {
        return response()->json(['message' => 'غير مصرح لك بتعديل هذا الطلب'], 403);
    }

    $validated = $request->validate([
        'request_type' => 'required|in:buy,rent,appointment',
        // لا نسمح للزبون بتعديل الحالة
    ]);

    $validated['customer_id'] = $customer->id;
    $validated['property_id'] = $property_id;

    $updatedRequest = $this->requestServ->updateRequest($id, $validated);

    return response()->json([
        'status' => true,
        'message' => 'تم تعديل الطلب بنجاح',
        'data' => $updatedRequest
    ]);
}

    public function destroy($id)
{
    $existing = $this->requestServ->getById($id);
    $user = Auth::user();

    // التحقق إن كان المستخدم موظفًا من نوع Data Entry
    if ($user->employee && $user->employee->role === 'Data_Entry') {
        $this->requestServ->deleteRequest($id);
        return response()->json(['message' => 'Deleted successfully']);
    }

    // إذا كان المستخدم زبونًا
    $customer = $user->customer()->first();

    if (!$customer) {
        return response()->json(['message' => 'الزبون غير موجود'], 403);
    }

    // التحقق من ملكية الطلب
    if ($existing->customer_id !== $customer->id) {
        return response()->json(['message' => 'غير مصرح لك بحذف هذا الطلب'], 403);
    }

    // حذف الطلب
    $this->requestServ->deleteRequest($id);
    return response()->json(['message' => 'تم حذف الطلب بنجاح']);
}

   
 public function getCustomerRequests()
{
   
    $user = Auth::user();
   
    $customer = $user->customer()->first();

    if (!$customer) {
        return response()->json([
            'message' => 'الزبون غير موجود أو غير مسجل',
        ], 404);
    }

    $requests = $this->requestServ->getRequestsByCustomerId($customer->id);

    // التأكد من وجود طلبات للزبون
    if ($requests->isEmpty()) {
        return response()->json([
            'message' => 'لا توجد طلبات لهذا الزبون',
        ], 404);
    }

    // إرجاع الطلبات
    return response()->json([
        'message' => 'تم جلب طلبات الزبون بنجاح',
        'data' => $requests,
    ]);
}

public function deleteMyRequestForProperty($propertyId)
{
    $user = Auth::user();
    $customer = $user->customer;

    if (!$customer) {
        return response()->json(['message' => 'الزبون غير موجود'], 404);
    }

    $deleted = $this->requestServ->deleteCustomerRequestForProperty($customer->id, $propertyId);

    if ($deleted) {
        return response()->json(['message' => 'تم حذف الطلب بنجاح']);
    }

    return response()->json(['message' => 'الطلب غير موجود أو لا يخص الزبون'], 404);
}
}
