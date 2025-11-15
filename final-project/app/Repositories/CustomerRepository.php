<?php

namespace App\Repositories;

use App\Models\Customer;

class CustomerRepository
{
    public function create(array $data)
    {
        return Customer::create($data);
    }

    public function find($id)
    {
        return Customer::find($id);
    }

    public function findByUserId($userId)
    {
        return Customer::where('user_id', $userId)->first();
    }

    public function update(Customer $customer, array $data)
    {
        return $customer->update($data);
    }

    public function delete(Customer $customer)
    {
        return $customer->delete();
    }

    public function getAll()
    {
        return Customer::with('user')->get();
    }

    public function getById($id)
    {
        return Customer::with('user')->find($id);
    }
}
