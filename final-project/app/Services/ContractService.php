<?php

namespace App\Services;

use App\Repositories\ContractRepository;
use App\Repositories\CustomerRepository;
use App\Services\FirebaseService;
use App\Models\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;

class ContractService
{
    protected $contractRepo;
    protected $customerRepo;
    protected $firebase;

    public function __construct(
        ContractRepository $contractRepo,
        CustomerRepository $customerRepo,
        FirebaseService $firebase
    ) {
        $this->contractRepo = $contractRepo;
        $this->customerRepo = $customerRepo;
        $this->firebase = $firebase;
    }

    public function createContract(array $data)
    {
        $createdContract = $this->contractRepo->create($data);

        \Log::info('Contract created successfully with ID: ' . $createdContract->id);

        // إرسال الإشعار للزبون عند رفع العقد
        if (isset($data['request_id'])) {
            \Log::info('Sending contract upload notification for request: ' . $data['request_id']);
            $this->sendContractUploadNotification($data['request_id']);
        } else {
            \Log::warning('No request_id found in contract data: ' . json_encode($data));
        }

        return $createdContract;
    }

    /**
     * إرسال إشعار للزبون عند رفع العقد
     */
    private function sendContractUploadNotification($requestId)
    {
        // جلب معلومات الطلب والزبون والعقار
        $request = Request::with(['customer.user', 'property'])->find($requestId);
        
        if (!$request || !$request->customer || !$request->customer->user) {
            \Log::error('Request or customer not found for ID: ' . $requestId);
            return;
        }

        $customer = $request->customer;
        $property = $request->property;
        
        \Log::info('Sending contract upload notification to customer: ' . $customer->user->name);
        \Log::info('Property: ' . ($property->name ?: 'عقار جديد'));
        \Log::info('Request type: ' . $request->request_type);

        // التحقق من وجود توكنات أجهزة للزبون
        if ($customer->user->deviceTokens->isEmpty()) {
            \Log::warning('Customer has no device tokens: ' . $customer->user->name);
            return;
        }

        \Log::info('Customer has ' . $customer->user->deviceTokens->count() . ' device tokens');

        // إرسال الإشعار لجميع أجهزة الزبون
        foreach ($customer->user->deviceTokens as $token) {
            \Log::info('Sending notification to customer token: ' . $token->device_token);
            
            $result = $this->firebase->sendNotification(
                $token->device_token,
                'تم رفع العقد',
                "تم رفع العقد الخاص بك للعقار: " . ($property->name ?: 'عقار جديد')
            );
            
            \Log::info('Firebase response for customer: ' . json_encode($result));
        }
    }



   public function updateContract(int $id, array $data)
{
    $contract = $this->contractRepo->find($id);
    if (!$contract) {
        throw new ModelNotFoundException("Contract not found");
    }

    $authenticatedCustomer = auth()->user()->customer;

    if (!$authenticatedCustomer || $contract->request->customer_id !== $authenticatedCustomer->id) {
        abort(403, 'ليس لديك صلاحية تعديل هذا العقد');
    }

    $this->contractRepo->update($contract, $data);
    return $contract;
}


    public function deleteContract(int $id)
    {
        $contract = $this->contractRepo->find($id);
        if (!$contract) {
            throw new ModelNotFoundException("Contract not found");
        }
        return $this->contractRepo->delete($contract);
    }

    public function getContractById(int $id)
    {
        $contract = $this->contractRepo->find($id);
        if (!$contract) {
            throw new ModelNotFoundException("Contract not found");
        }
        return $contract;
    }

    public function getAllContracts()
    {
        return $this->contractRepo->all();
    }

    public function getContractByRequestId(int $requestId)
    {
        return $this->contractRepo->getByRequestId($requestId);
    }

     public function getCustomerActiveContracts($customerId)
    {
        return $this->contractRepo->getActiveContractsByCustomer($customerId);
    }

    public function getCustomerFinishedContracts($customerId)
    {
        return $this->contractRepo->getFinishedContractsByCustomer($customerId);
    }

    public function getAllActiveContracts()
    {
        return $this->contractRepo->getAllActiveContracts();
    }

    public function getAllFinishedContracts()
    {
        return $this->contractRepo->getAllFinishedContracts();
    }
//get complaints
    public function getComplaintByContractId(int $id)
{
    return $this->contractRepo->getComplaintByContractId($id);
}

public function updateStatusWithDependencies(int $contractId, string $status, ?string $complaint = null)
{
    $contract = $this->getContractById($contractId);

    $authenticatedCustomer = auth()->user()->customer;
    if (!$authenticatedCustomer || $contract->request->customer_id !== $authenticatedCustomer->id) {
        abort(403, 'ليس لديك صلاحية تعديل هذا العقد');
    }

    // تحديث بيانات العقد
    $data = ['status' => $status];
    if ($status === 'rejected' && $complaint) {
        $data['complaint'] = $complaint;
    }

    $this->contractRepo->update($contract, $data);

    // تحديث حالة الطلب
    $contract->request->update(['status' => $status]);

    // إذا كان طلب إيجار وتمت الموافقة عليه، غيّر حالة العقار إلى rented
    if ($status === 'approved' && $contract->request->request_type === 'rent') {
        $property = $contract->request->property;
        $property->status = 'rented';
        $property->save();
    }

    // إرسال إشعار للموظفين عند تغيير حالة العقد
    $this->sendContractStatusNotification($contract, $status, $complaint);

    return $contract->fresh();
}

    /**
     * إرسال إشعار للموظفين عند موافقة أو رفض العقد
     */
    private function sendContractStatusNotification($contract, $status, $complaint = null)
    {
        try {
            // جلب جميع الموظفين (موظفي إدخال البيانات والمدراء)
            $employees = \App\Models\Employee::with('user.deviceTokens')
                ->whereIn('role', ['Data_Entry', 'Manager', 'Admin'])
                ->get();

            if ($employees->isEmpty()) {
                \Log::warning('No employees found to send notification');
                return;
            }

            $customer = $contract->request->customer;
            $property = $contract->request->property;
            $customerName = $customer->user->name ?? 'زبون';
            $propertyName = $property->name ?? 'عقار';

            // تحديد محتوى الإشعار حسب الحالة
            if ($status === 'approved') {
                $title = 'تمت الموافقة على العقد';
                $body = "الزبون {$customerName} وافق على العقد للعقار: {$propertyName}";
            } else {
                $title = 'تم رفض العقد';
                $body = "الزبون {$customerName} رفض العقد للعقار: {$propertyName}";
                if ($complaint) {
                    $body .= " - السبب: {$complaint}";
                }
            }

            // إرسال الإشعار لجميع الموظفين
            foreach ($employees as $employee) {
                if ($employee->user && $employee->user->deviceTokens->isNotEmpty()) {
                    foreach ($employee->user->deviceTokens as $token) {
                        \Log::info("Sending notification to employee: {$employee->user->name} - {$title}");
                        
                        $result = $this->firebase->sendNotification(
                            $token->device_token,
                            $title,
                            $body
                        );
                        
                        \Log::info("Firebase response for employee: " . json_encode($result));
                    }
                }
            }

            \Log::info("Contract status notification sent successfully to {$employees->count()} employees");

        } catch (\Exception $e) {
            \Log::error("Error sending contract status notification: " . $e->getMessage());
        }
    }

}
