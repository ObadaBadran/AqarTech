<?php

namespace App\Repositories;

use App\Models\User;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Employee;
use Illuminate\Support\Facades\Hash;

class AuthRepository
{
    public function registerCustomer(array $data)
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'customer',
        ]);

        Customer::create([
            'user_id' => $user->id,
        ]);

        return $user;
    }

    public function registerAdmin(array $data)
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'admin',
        ]);

        Admin::create([
            'user_id' => $user->id,
        ]);

        return $user;
    }

   
}
