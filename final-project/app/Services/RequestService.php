<?php

namespace App\Services;
use App\Repositories\RequestRepository;
use App\Repositories\EmployeeRepository;
use App\Services\FirebaseService;
use App\Models\Property;

class RequestService
{
    protected $requestRepo;
    protected $employeeRepo;
    protected $firebase;

    public function __construct(
        RequestRepository $requestRepo,
        EmployeeRepository $employeeRepo,
        FirebaseService $firebase
    ) {
        $this->requestRepo = $requestRepo;
        $this->employeeRepo = $employeeRepo;
        $this->firebase = $firebase;
    }

    public function getAll()
    {
        $request = $this->requestRepo->all();
        if (!$request) {
            throw new ModelNotFoundException("requests not found");
        }
        return $request;
    }

    public function getRequestsByPropertyId($propertyId)
    {
    return $this->requestRepo->getByPropertyId($propertyId);
    }
//التحقق من وجود طلب على العقار 
    public function getExistingRequest($customerId, $propertyId)
{
    return $this->requestRepo->getByCustomerAndPropertySingle($customerId, $propertyId);
}

    // طلبات زبون معين لعقار معين
public function getCustomerRequestsForProperty($customerId, $propertyId)
{
    return $this->requestRepo->getByCustomerAndProperty($customerId, $propertyId);
}
//اعادة طلبي على عقار معين طلب معين على عقار معين
public function getRequestByIdAndCustomerAndProperty($id, $customerId, $propertyId)
{
    return $this->requestRepo->getByIdCustomerAndProperty($id, $customerId, $propertyId);
}
    public function getById($id)
    {
        return $this->requestRepo->find($id);
    }

    public function createRequest(array $data)
    {
        $createdRequest = $this->requestRepo->create($data);

        // إرسال الإشعارات عند إنشاء أي طلب (إيجار أو بيع)
        if (isset($data['property_id']) && isset($data['request_type']) && in_array($data['request_type'], ['rent', 'buy'])) {
            \Log::info('Sending request notification for property: ' . $data['property_id'] . ' with type: ' . $data['request_type']);
            $this->sendRequestNotification($data['property_id'], $data['request_type']);
        } else {
            \Log::info('Notification not sent. Data: ' . json_encode($data));
        }

        return $createdRequest;
    }

    /**
     * إرسال إشعار لطلب إيجار أو بيع عقار معين
     */
    private function sendRequestNotification($propertyId, $requestType)
    {
        // جلب معلومات العقار
        $property = Property::find($propertyId);
        if (!$property) {
            \Log::error('Property not found for ID: ' . $propertyId);
            return;
        }

        \Log::info('Property found: ' . $property->name);

        // إرسال الإشعارات للموظفين المسؤولين عن العقارات
        $employees = $this->employeeRepo->getEmployeesWithRoleAndTokens('Data_Entry');
        
        \Log::info('Found ' . $employees->count() . ' employees with Data_Entry role');

        if ($employees->isEmpty()) {
            \Log::warning('No employees found with Data_Entry role');
            return;
        }

        // تحديد نوع الطلب للنص
        $requestTypeText = $requestType === 'rent' ? 'إيجار' : 'شراء';
        $title = 'طلب ' . $requestTypeText . ' جديد';

        foreach ($employees as $employee) {
            \Log::info('Employee: ' . $employee->name . ' has ' . $employee->deviceTokens->count() . ' device tokens');
            
            foreach ($employee->deviceTokens as $token) {
                \Log::info('Sending notification to token: ' . $token->device_token);
                
                $result = $this->firebase->sendNotification(
                    $token->device_token,
                    $title,
                    "تم تقديم طلب " . $requestTypeText . " للعقار: " . ($property->name ?: 'عقار جديد')
                );
                
                \Log::info('Firebase response: ' . json_encode($result));
            }
        }
    }

    public function updateRequest($id,array $data)
    {
        $request = $this->requestRepo->find($id);
        return $this->requestRepo->update($request, $data);

    }

    public function deleteRequest($id)
    {
        $request = $this->requestRepo->find($id);
        return $this->requestRepo->delete($request);
    }

    // حذف طلب زبون معين لعقار معين
public function deleteCustomerRequestForProperty($customerId, $propertyId)
{
    return $this->requestRepo->deleteByCustomerAndProperty($customerId, $propertyId);
}

    public function getRequestsByCustomerId($customerId)
{
    return $this->requestRepo->getByCustomerId($customerId);
}

public function getRequestByIdAndProperty($id, $propertyId)
{
    return $this->requestRepo->getByIdAndProperty($id, $propertyId);
}
//
public function indexAdmin()
{
    return $this->requestRepo->getAllForAdmin();
}
}