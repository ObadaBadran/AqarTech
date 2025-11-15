<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AppointmentService;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class AppointmentController extends Controller
{
    protected $appointService;

    public function __construct(AppointmentService $appointService)
    {
        $this->appointService = $appointService;
    }

    public function index()
    {
        $appointment = $this->appointService->getAll();
        return response()->json([
            'message' => 'appointments shown successfully',
            'data' => $appointment
        ]);
    }

    public function availableByProperty($propertyId)
    {
    $appointments = $this->appointService->getAvailableAppointments($propertyId);
    return response()->json([
        'message' => 'Available appointments fetched',
        'data' => $appointments
    ]);
    }

    public function reservedByProperty($propertyId)
    {
    $appointments = $this->appointService->getReservedAppointments($propertyId);

    return response()->json([
        'message' => 'Reserved appointments fetched successfully',
        'data' => $appointments
    ]);
}

  public function reserve(Request $request, $property_id)
{
    $validated = $request->validate([
        'appointment_ids' => 'required|array|min:1',
        'appointment_ids.*' => 'integer|exists:appointments,id'
    ]);

    try {
        $result = $this->appointService->reserveAppointments($validated['appointment_ids'], $property_id);
        return response()->json($result);
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => $e->getMessage()
        ], 409);
    }
}


    public function show($id)
    {
        try {
        $appointment = $this->appointService->getById($id);
        return response()->json([
            'message' => 'appointments shown successfully',
            'data' => $appointment
        ]);

    } catch (ModelNotFoundException $e) {
        return response()->json([
            'status' => false,
            'message' => 'Appointment not found'
        ], 404);
    }
    }

    

    public function store(Request $request, $property_id)
    {
        $validated = $request->validate([
            'appointment_time' => 'required|date|after:now',
            'is_available'     => 'boolean',
        ]);
    
        $validated['property_id'] = $property_id;
    
        $appointment = $this->appointService->createAppointment($validated);
    
        return response()->json($appointment, 201);
    }


    public function update(Request $request, $property_id, $id)
{
    $validated = $request->validate([
        'appointment_time' => 'required|date|after:now',
        'is_available'     => 'boolean',
    ]);

    $validated['property_id'] = $property_id;

    $appointment = $this->appointService->updateAppointment($id, $validated);

    return response()->json($appointment);
}

    public function destroy($id)
    {
        $this->appointService->deleteAppointment($id);
        return response()->json(['message' => 'Deleted successfully']);
    }

}
