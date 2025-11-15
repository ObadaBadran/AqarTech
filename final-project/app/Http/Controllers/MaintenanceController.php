<?php

namespace App\Http\Controllers;

use App\Models\Maintenance;
use App\Services\MaintenanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MaintenanceController extends Controller
{
    protected $maintenanceService;

    public function __construct(MaintenanceService $maintenanceService)
    {
        $this->maintenanceService = $maintenanceService;
    }


    public function fetch()
    {
        $maintenance = $this->maintenanceService->getMaintenance();

        if ($maintenance == '[]') {
            return response()->json([
                'message' => 'No maintenance request found for you',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'maintenance request fetched successfully',
            'data' => $maintenance
        ]);
    }


    // 3. إضافة طلب صيانة لعقار مؤجر فقط
    public function store(Request $request, $propertyId)
    {
        $validator = Validator::make($request->all(), [
            'maintenance_reason' => 'required|string|min:5',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = auth()->user();
        $customerId = $user->customer->id;

        $maintenance = $this->maintenanceService->addMaintenance($request->all(), $propertyId, $customerId);

        if ($maintenance === false) {
            return response()->json(['message' => 'العقار غير مستأجر من قبلك'], 403);
        }

        return response()->json([
            'message' => 'تم تقديم طلب الصيانة بنجاح',
            'maintenance' => $maintenance,
        ]);
    }

    public function show()
    {
        $maintenance = $this->maintenanceService->getAllMaintenance();
        return response()->json([
            'status' => true,
            'message' => 'Maintenance requests fetched successfully',
            'data' => $maintenance
        ]);
    }


    public function updateStatus(Request $request, $id)
    {
        $updatedStatus = $this->maintenanceService->updateStatus($request->all(), $id);

        return response()->json([
            'message' => 'Status updated successfully',
            'Status' => $updatedStatus,
        ]);    }


    public function update(Request $request, $id)
    {
        $user = auth()->user();
        $customerId = $user->customer->id;

        $maintenance = $this->maintenanceService->maintenanceRepository->getById($id);

        if ($maintenance->customer_id !== $customerId) {
            return response()->json(['message' => 'غير مخول لك تعديل هذا الطلب'], 403);
        }

        $updatedMaintenance = $this->maintenanceService->updateMaintenance($request->all(), $id);

        return response()->json([
            'message' => 'تم تحديث طلب الصيانة بنجاح',
            'maintenance' => $updatedMaintenance,
        ]);
    }


     public function destroy($id)
    {
        $user = auth()->user();
        $customerId = $user->customer->id;

        $maintenance = $this->maintenanceService->maintenanceRepository->getById($id);

        if ($maintenance->customer_id !== $customerId) {
            return response()->json(['message' => 'غير مخول لك حذف هذا الطلب'], 403);
        }

        $this->maintenanceService->deleteMaintenance($id);

        return response()->json(['message' => 'تم حذف طلب الصيانة بنجاح']);
    }

   public function getRentedProperties()
{
    try {
        $user = auth()->user();

        if (!$user || !$user->customer) {
            return response()->json(['message' => 'المستخدم غير مرتبط كزبون'], 403);
        }

        $customerId = $user->customer->id;

        $properties = $this->maintenanceService->getRentedPropertiesByCustomer($customerId);

        return response()->json([
            'message' => 'تم جلب العقارات المستأجرة بنجاح',
            'data' => $properties
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'message' => 'حدث خطأ أثناء جلب العقارات المستأجرة',
            'error' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile(),
        ], 500);
    }
}

// 2. عرض طلبات الصيانة لعقار معين (خاص بالزبون)
    public function getMaintenanceByProperty($propertyId)
    {
        $user = auth()->user();

        if (!$user || !$user->customer) {
            return response()->json(['message' => 'المستخدم غير مرتبط كزبون'], 403);
        }

        $maintenance = $this->maintenanceService->getMaintenanceByPropertyForCustomer($propertyId, $user->customer->id);

        return response()->json([
            'message' => 'تم جلب طلبات الصيانة للعقار بنجاح',
            'data' => $maintenance,
        ]);
    }

    public function destroyByManager($id)
{
    $maintenance = $this->maintenanceService->getByIdMaintenance($id);
    $this->maintenanceService->deleteMaintenance($id);

    return response()->json(['message' => 'تم حذف طلب الصيانة بنجاح من قبل المدير']);
}

}
