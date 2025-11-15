<?php

namespace App\Services;

use App\Repositories\AdvertisementRepository;
use Illuminate\Support\Facades\Auth;


class AdvertisementServices
{
    protected $repository;

    public function __construct(AdvertisementRepository $repository)
    {
        $this->repository = $repository;
    }

    public function getAll()
    {
        $adv = $this->repository->all();
        if (!$adv) {
            throw new ModelNotFoundException("Appointment not found");
        }
        return $adv;
    }

    public function getById($id)
    {
        return $this->repository->find($id);
    }

    public function create(array $data)
    {
        $employee_id = Auth::user()->employee->id; 
        $data['employee_id'] = $employee_id;
        if (isset($data['image'])) {
            $data['image'] = $this->saveImage($data['image'], 'ads');
        }

        return $this->repository->create($data);
    }

    public function update($id, array $data)
    {        

        $employee_id = Auth::user()->employee->id; 
        $data['employee_id'] = $employee_id;
        $advertisement = $this->repository->find($id);
        
        if (isset($data['image'])) {
            $data['image'] = $this->saveImage($data['image'], 'ads');
        }

        return $this->repository->update($advertisement, $data);
    }

    
    public function delete($id)
    {
        $advertisement = $this->repository->find($id); 
        return $this->repository->delete($advertisement); 
    }

    private function saveImage($photo, $folder)
    {
        $imageName = time() . '.' . $photo->getClientOriginalExtension();
        $path = $photo->storeAs('public/' . $folder, $imageName); 
        return basename($path); 
    }
}