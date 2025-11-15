<?php


namespace App\Repositories;

use App\Models\Request as PropertyRequest;
use App\Models\Maintenance;

class MaintenanceRepository
{

    public function getById($id)
    {
        return Maintenance::findOrFail($id);
    }
    

    public function isOwner(Maintenance $maintenance)
{
    $user = auth()->user();

    if (!$user || !$user->customer) {
        return false;
    }

    return $maintenance->customer_id === $user->customer->id;
}

    public function addMaintenance(array $data, $id)
    {
        $maintenance = Maintenance::create(
            [
                'customer_id' => auth()->user()->customer->id,
                'property_id' => $id,
                'maintenance_reason' => $data['maintenance_reason'],
                'status' => 'pending',
            ]
        );
        return $maintenance;
    }

    public function update(Maintenance $maintenance, array $data)
    {
        return $maintenance->update($data);
    }

    public function fetch()
    {
        $id = auth()->user()->customer->id;
        $maintenance = Maintenance::where('customer_id', $id)->get();

        return $maintenance;
    }


    public function delete(Maintenance $maintenance)
    {
        return $maintenance->delete();
    }

    public function getAll()
    {
        return Maintenance::all();
    }
   //get rented properties by customer
   public function getRentedPropertiesByCustomer($customerId)
{
    $rentedProperties = PropertyRequest::where('customer_id', $customerId)
        ->where('request_type', 'rent')
        ->where('status', 'approved')
        ->whereHas('contract', function ($query) {
            $query->where('status', 'approved');
        })
        ->with('property') // لجلب معلومات العقار المرتبط بالطلب
        ->get()
        ->pluck('property') // أخذ العقارات فقط
        ->unique('id') // في حال تكرار نفس العقار
        ->values(); // لإعادة فهرسة النتائج

    return $rentedProperties;
}

   public function isPropertyRentedByCustomer($propertyId, $customerId)
    {
        return PropertyRequest::where('customer_id', $customerId)
            ->where('property_id', $propertyId)
            ->where('request_type', 'rent')
            ->where('status', 'approved')
            ->whereHas('contract', function ($query) {
                $query->where('status', 'approved');
            })
            ->exists();
    }

 // جلب طلبات الصيانة لعقار معين والزبون مالكه
    public function getMaintenanceByPropertyForCustomer($propertyId, $customerId)
    {
        return Maintenance::where('property_id', $propertyId)
            ->where('customer_id', $customerId)
            ->get();
    }



}
