<?php 

namespace App\Services;

use App\Repositories\EmployeeRepository;

class EmployeeService 
{
    protected $employeeRepo;

    public function __construct(EmployeeRepository $employeeRepo)
    {
        $this->employeeRepo = $employeeRepo;
    }


    public function registerEmployee(array $data)
    {
        return $this->employeeRepo->registerEmployee($data);
    }

    public function getAllEmployees()
    {
        return $this->employeeRepo->getAll();
    }

    public function getEmployeeById($id)
    {
        $employee = $this->employeeRepo->getById($id);
        if (!$employee) {
            throw new ModelNotFoundException("Employee not found");
        }
        return $employee;
    }

    public function updateEmployee($id, array $data)
    {
        $employee = $this->employeeRepo->getById($id);

      
        $employeeUpdateData = [];
        if (isset($data['phone'])) $employeeUpdateData['phone'] = $data['phone'];
        if (isset($data['role']))  $employeeUpdateData['role']  = $data['role'];

        if (!empty($employeeUpdateData)) {
            $this->employeeRepo->update($employee, $employeeUpdateData);
        }

       
        $userUpdateData = [];
        if (isset($data['name']))  $userUpdateData['name']  = $data['name'];
        if (isset($data['email'])) $userUpdateData['email'] = $data['email'];

        if (!empty($userUpdateData)) {
            $this->employeeRepo->updateUser($employee, $userUpdateData);
        }

        return $this->employeeRepo->getById($id);
    }

    public function deleteEmployee($id)
    {
        $employee = $this->employeeRepo->getById($id);
        return $this->employeeRepo->delete($employee);
    }
}