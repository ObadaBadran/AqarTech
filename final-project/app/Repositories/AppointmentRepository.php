<?php

namespace App\Repositories;

use App\Models\Appointment;
use Illuminate\Support\Facades\DB;

class AppointmentRepository
{
    public function all()
    {
        return Appointment::all();
    }

    public function getAvailableByProperty($propertyId)
    {
        return Appointment::where('property_id', $propertyId)
                          ->where('is_available', true)
                          ->get();
    }

    public function getReservedByProperty($propertyId)
{
    return Appointment::where('property_id', $propertyId)
                  ->where('is_available', false)
                  ->with(['customer.user:id,name']) 
                  ->get();
}


    public function getByIds(array $ids)
    {
        return Appointment::whereIn('id', $ids)->get();
    }

    public function markAsUnavailable(array $ids)
    {
        return Appointment::whereIn('id', $ids)->update(['is_available' => false]);
    }

    public function attachCustomerToAppointments(int $customerId, array $appointmentIds)
    {
        $now = now();
        $records = [];

        foreach ($appointmentIds as $appointmentId) {
            $records[] = [
                'customer_id' => $customerId,
                'appointment_id' => $appointmentId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return DB::table('appointment_customer')->insert($records);
    }

    public function find($id)
    {
        return Appointment::findOrFail($id);
    }

    public function create(array $data)
    {
        return Appointment::create($data);
    }

    public function update(Appointment $appointment, array $data)
    {
        $appointment->update($data);
        return $appointment;
    }

    public function delete(Appointment $appointment)
    {
        return $appointment->delete();
    }
}
