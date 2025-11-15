<?php

namespace App\Repositories;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Hash;


class EmployeeRepository
{
    public function registerEmployee(array $data)
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'employee',
        ]);

        Employee::create([
            'user_id' => $user->id,
            'phone_number' => $data['phone'] ?? null,
            'role' => $data['role'], 
        ]);

        return $user;
    }

    public function getAll()
    {
        return Employee::with('user')->get(); 
    }

    public function getById($id)
    {
        return Employee::with('user')->findOrFail($id);
    }

    public function update(Employee $employee, array $data)
    {
        return $employee->update($data);
    }

    public function updateUser($employee, array $data)
    {
        return $employee->user->update($data);
    }

    public function delete(Employee $employee)
    {
        $employee->user()->delete(); 
        return $employee->delete();
    }


   public function getEmployeesWithRoleAndTokens($role)
{
    return \App\Models\User::where('role', 'employee')
        ->whereHas('employee', function ($query) use ($role) {
            $query->where('role', $role); 
        })
        ->with(['employee', 'deviceTokens'])
        ->get();
}



}
