<?php


namespace App\Services;


use App\Repositories\MaintenanceRepository;

class MaintenanceService
{
    protected $maintenanceRepository;

    public function __construct(MaintenanceRepository $maintenanceRepository)
    {
        $this->maintenanceRepository = $maintenanceRepository;
    }


    public function getAllMaintenance()
    {
        return $this->maintenanceRepository->getAll();
    }



     public function addMaintenance(array $data, $propertyId, $customerId)
    {
        if (!$this->isPropertyRentedByCustomer($propertyId, $customerId)) {
            return false;
        }

        return $this->maintenanceRepository->addMaintenance($data, $propertyId);
    }

    public function updateMaintenance(array $data, $id)
    {
        $maintenance = $this->maintenanceRepository->getById($id);

        $isOwner = $this->maintenanceRepository->isOwner($maintenance);

        if ($isOwner) {
            // تحديث بيانات طلب الصيانة
            $MaintenanceUpdateData = [];
            if (isset($data['maintenance_reason'])) $MaintenanceUpdateData['maintenance_reason'] = $data['maintenance_reason'];

            if (!empty($MaintenanceUpdateData)) {
                $this->maintenanceRepository->update($maintenance, $MaintenanceUpdateData);
            }
            return $this->maintenanceRepository->getById($id);

        }  else return false;

    }

    public function getMaintenance()
    {
        return $this->maintenanceRepository->fetch();
    }

    public function getByIdMaintenance($id){
         return $this->maintenanceRepository->getById($id);
    }


    public function updateStatus(array $data, $id)
    {
        $maintenance = $this->maintenanceRepository->getById($id);

        $StatusUpdateData = [];
        if (isset($data['status'])) $StatusUpdateData['status'] = $data['status'];

        if (!empty($StatusUpdateData)) {
            $this->maintenanceRepository->update($maintenance, $StatusUpdateData);
        }
        return $this->maintenanceRepository->getById($id);

    }


   public function deleteMaintenance($id)
{
    $maintenance = $this->maintenanceRepository->getById($id);

    if (!$maintenance) {
        return false; // أو يمكنك إرجاع استجابة مناسبة مثل رسالة "غير موجود"
    }

    $isOwner = $this->maintenanceRepository->isOwner($maintenance);
    if ($isOwner) {
        return $this->maintenanceRepository->delete($maintenance);
    }
    return false;
}

    public function getRentedPropertiesByCustomer($customerId)
   {
    return $this->maintenanceRepository->getRentedPropertiesByCustomer($customerId);
   }

    public function isPropertyRentedByCustomer($propertyId, $customerId)
    {
        return $this->maintenanceRepository->isPropertyRentedByCustomer($propertyId, $customerId);
    }

     // جلب طلبات الصيانة لعقار معين
    public function getMaintenanceByPropertyForCustomer($propertyId, $customerId)
    {
        return $this->maintenanceRepository->getMaintenanceByPropertyForCustomer($propertyId, $customerId);
    }

}
