<?php

namespace App\Services;

use App\Repositories\CategoryRepository;
use Illuminate\Support\Facades\Auth;

class CategoryService
{
    protected $repository;

    public function __construct(CategoryRepository $repository)
    {
        $this->repository = $repository;
    }

    public function getAll()
    {
        $category = $this->repository->all();
        if (!$category) {
            throw new ModelNotFoundException("Employee not found");
        }
        return $category;
    }

    public function getById($id)
    {
        return $this->repository->find($id);
    }

    public function createCategory(array $data)
    {
        return $this->repository->create($data);
    }

    public function update($id, array $data)
    {        
        
        $category = $this->repository->find($id);
        if (!$category) {
            throw new ModelNotFoundException("Employee not found");
        }

        return $this->repository->update($category, $data);
    }

    
    public function delete($id)
    {
        $category = $this->repository->find($id); 
        return $this->repository->delete($category); 
    }
    
}