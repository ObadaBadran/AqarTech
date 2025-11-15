<?php

namespace App\Services;

use App\Repositories\AppointmentRepository;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class AppointmentService
{
    protected $appointRepo;
    protected $firebase;

    public function __construct(AppointmentRepository $appointRepo, FirebaseService $firebase)
    {
        $this->appointRepo = $appointRepo;
        $this->firebase = $firebase;
    }

    public function getAll()
    {
        $appointment = $this->appointRepo->all();
        if ($appointment->isEmpty()) {
            throw new ModelNotFoundException("appointment not found");
        }
        return $appointment;
    }

    public function getAvailableAppointments($propertyId)
    {
        return $this->appointRepo->getAvailableByProperty($propertyId);
    }
    public function getReservedAppointments($propertyId)
{
    return $this->appointRepo->getReservedByProperty($propertyId);
}

    public function reserveAppointments(array $appointmentIds, $propertyId)
{
    return DB::transaction(function () use ($appointmentIds, $propertyId) {
        $appointments = $this->appointRepo->getByIds($appointmentIds);

        foreach ($appointments as $appointment) {
            if (!$appointment->is_available) {
                throw new Exception('One or more appointments are not available');
            }

            if ($appointment->property_id != $propertyId) {
                throw new Exception('One or more appointments do not belong to the given property');
            }
        }

        $this->appointRepo->markAsUnavailable($appointmentIds);

        $user = Auth::user();
        $customer = $user->customer;

        if (!$customer) {
            throw new Exception("Only customers can reserve appointments.");
        }

        $this->appointRepo->attachCustomerToAppointments($customer->id, $appointmentIds);

        // إرسال إشعار للزبون عند حجز الموعد
        $this->sendAppointmentReservationNotification($customer, $appointments, $propertyId);

        // إرسال إشعار للموظف (عرض العقار) عند حجز الموعد
        $this->sendAppointmentReservationNotificationToEmployee($customer, $appointments, $propertyId);

        return ['status' => true, 'message' => 'Appointments reserved successfully'];
    });
}

    /**
     * إرسال إشعار للزبون عند حجز الموعد
     */
    private function sendAppointmentReservationNotification($customer, $appointments, $propertyId)
    {
        try {
            // جلب معلومات العقار
            $property = \App\Models\Property::find($propertyId);
            if (!$property) {
                \Log::warning('Property not found for appointment notification');
                return;
            }

            // جلب معلومات الموظف (عرض العقار)
            $employee = $appointments->first()->employee;
            if (!$employee) {
                \Log::warning('Employee not found for appointment notification');
                return;
            }

            $customerName = $customer->user->name ?? 'زبون';
            $propertyName = $property->name ?? 'عقار';
            $employeeName = $employee->user->name ?? 'موظف';

            // تحديد عدد المواعيد المحجوزة
            $appointmentCount = $appointments->count();
            $appointmentText = $appointmentCount === 1 ? 'موعد' : 'مواعيد';

            $title = 'تم حجز الموعد بنجاح';
            $body = "مرحباً {$customerName}، تم حجز {$appointmentCount} {$appointmentText} للعقار: {$propertyName} مع {$employeeName}";

            // التحقق من وجود توكنات أجهزة للزبون
            if ($customer->user->deviceTokens->isEmpty()) {
                \Log::warning('Customer has no device tokens: ' . $customerName);
                return;
            }

            // إرسال الإشعار لجميع أجهزة الزبون
            foreach ($customer->user->deviceTokens as $token) {
                \Log::info("Sending appointment reservation notification to customer: {$customerName}");
                
                $result = $this->firebase->sendNotification(
                    $token->device_token,
                    $title,
                    $body
                );
                
                \Log::info("Firebase response for customer: " . json_encode($result));
            }

            \Log::info("Appointment reservation notification sent successfully to customer: {$customerName}");

        } catch (\Exception $e) {
            \Log::error("Error sending appointment reservation notification: " . $e->getMessage());
        }
    }

    /**
     * إرسال إشعار للموظف (عرض العقار) عند حجز الموعد
     */
    private function sendAppointmentReservationNotificationToEmployee($customer, $appointments, $propertyId)
    {
        try {
            // جلب معلومات العقار
            $property = \App\Models\Property::find($propertyId);
            if (!$property) {
                \Log::warning('Property not found for employee notification');
                return;
            }

            // جلب معلومات الموظف (عرض العقار)
            $employee = $appointments->first()->employee;
            if (!$employee) {
                \Log::warning('Employee not found for employee notification');
                return;
            }

            $customerName = $customer->user->name ?? 'زبون';
            $propertyName = $property->name ?? 'عقار';

            // تحديد عدد المواعيد المحجوزة
            $appointmentCount = $appointments->count();
            $appointmentText = $appointmentCount === 1 ? 'موعد' : 'مواعيد';

            $title = 'تم حجز موعد جديد';
            $body = "تم حجز {$appointmentCount} {$appointmentText} للعقار: {$propertyName} من قبل الزبون: {$customerName}";

            // التحقق من وجود توكنات أجهزة للموظف
            if ($employee->user->deviceTokens->isEmpty()) {
                \Log::warning('Employee has no device tokens: ' . $employee->user->name);
                return;
            }

            // إرسال الإشعار لجميع أجهزة الموظف
            foreach ($employee->user->deviceTokens as $token) {
                \Log::info("Sending appointment reservation notification to employee: {$employee->user->name}");
                
                $result = $this->firebase->sendNotification(
                    $token->device_token,
                    $title,
                    $body
                );
                
                \Log::info("Firebase response for employee: " . json_encode($result));
            }

            \Log::info("Appointment reservation notification sent successfully to employee: {$employee->user->name}");

        } catch (\Exception $e) {
            \Log::error("Error sending appointment reservation notification to employee: " . $e->getMessage());
        }
    }

    public function getById($id)
    {
        return $this->appointRepo->find($id);
    }

    public function createAppointment(array $data)
    {
        $data['employee_id'] = auth()->user()->employee->id;
        return $this->appointRepo->create($data);
    }
    

    public function updateAppointment($id, array $data)
    {
        $data['employee_id'] = auth()->user()->employee->id;
        $appointment = $this->appointRepo->find($id);
        return $this->appointRepo->update($appointment, $data);
    }

    public function deleteAppointment($id)
    {
        $appointment = $this->appointRepo->find($id);
        return $this->appointRepo->delete($appointment);
    }
}
