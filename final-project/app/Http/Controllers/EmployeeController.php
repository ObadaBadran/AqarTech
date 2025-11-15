<?php

namespace App\Http\Controllers;

use App\Services\EmployeeService;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EmployeeController extends Controller
{
    public function __construct(EmployeeService $employeeService)
    {
        $this->employeeService = $employeeService;
    }

    public function registerEmployee(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:255',
            'email'          => 'required|string|email|max:255|unique:users',
            'password'       => 'required|string|min:6|confirmed',
            'phone'          => 'nullable|string',
            'role'  => 'required|in:Data_Entry,Property_Viewer,Maintenance_Manager',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $this->employeeService->registerEmployee($request->all());

        return response()->json(['message' => 'Employee registered successfully', 'user' => $user], 201);
    }


    public function update(Request $request, $id)
{
    $updatedEmployee = $this->employeeService->updateEmployee($id, $request->all());
    return response()->json([
        'message' => 'Employee updated successfully',
        'employee' => $updatedEmployee,
    ]);
}

public function destroy($id)
{
    $this->employeeService->deleteEmployee($id);
    return response()->json(['message' => 'Employee deleted successfully']);
}

public function index()
    {
        $employees = $this->employeeService->getAllEmployees();
        return response()->json([
            'status' => true,
            'message' => 'Employees fetched successfully',
            'data' => $employees
        ]);
    }

    
    public function show($id)
    {
        try {
            $employee = $this->employeeService->getEmployeeById($id);
            return response()->json([
                'status' => true,
                'message' => 'Employee details fetched successfully',
                'data' => $employee
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Employee not found'
            ], 404);
        }
    }
    
}
