<?php 

namespace App\Services;

use App\Repositories\EmployeeRepository;
use App\Services\FirebaseService;
use App\Repositories\PropertyRequestRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class PropertyRequestService{
    protected $repository;
     protected $employeeRepo;
    protected $firebase;

     public function __construct(
        PropertyRequestRepository $repository,
        EmployeeRepository $employeeRepo,
        FirebaseService $firebase
    ) {
        $this->repository = $repository;
        $this->employeeRepo = $employeeRepo;
        $this->firebase = $firebase;
    }

    public function getAllProps(){
        return $this->repository->getAll();
    }

    public function getById($id){
        return $this->repository->getById($id);
    }
    
    //get my request
    public function addPropertyRequest(array $data){
    $createdRequest = $this->repository->store($data);

    \Log::info('Property request created successfully with ID: ' . $createdRequest->id);

    // إرسال الإشعارات
    $employees = $this->employeeRepo->getEmployeesWithRoleAndTokens('Data_Entry');

    \Log::info('Found ' . $employees->count() . ' employees with Data_Entry role');

    if ($employees->isEmpty()) {
        \Log::warning('No employees found with Data_Entry role');
        return $createdRequest;
    }

    foreach ($employees as $employee) {
        \Log::info('Employee: ' . $employee->name . ' has ' . $employee->deviceTokens->count() . ' device tokens');
        
        if ($employee->deviceTokens->isEmpty()) {
            \Log::warning('Employee ' . $employee->name . ' has no device tokens');
            continue;
        }

        foreach ($employee->deviceTokens as $token) {
            \Log::info('Sending notification to employee: ' . $employee->name . ' with token: ' . $token->device_token);
            
            try {
                $result = $this->firebase->sendNotification(
                    $token->device_token,
                    'طلب جديد لإضافة عقار',
                    'قام زبون بتقديم طلب لإضافة عقار'
                );
                
                \Log::info('Firebase response for employee ' . $employee->name . ': ' . json_encode($result));
            } catch (\Exception $e) {
                \Log::error('Error sending notification to employee ' . $employee->name . ': ' . $e->getMessage());
            }
        }
    }

    \Log::info('Property request notifications sent successfully');

    return $createdRequest;
}
    public function updatePropertyRequest(array $data,$id){
        $props = $this->repository->getById($id);
        if(!$props){
             throw new ModelNotFoundException("request not found");
        }
        return $this->repository->update($data, $props);
    }
    public function deletePropertyRequest($id){
        $props = $this->repository->getById($id);
        if(!$props){
            throw new ModelNotFoundException("request not found");
        }
        return $this->repository->delete($props);
    }

    public function getMy($customerId)
{
    return $this->repository->getMyRequests($customerId);
}
}