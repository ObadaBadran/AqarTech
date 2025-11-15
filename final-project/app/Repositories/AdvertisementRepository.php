<?php

namespace App\Repositories;

use App\Models\Advertisement;

class AdvertisementRepository
{
    public function all()
    {
        return Advertisement::all();
    }

    public function find($id)
    {
        return Advertisement::findOrFail($id);
    }

    public function create(array $data)
    {
        return Advertisement::create($data);
    }

    public function update(Advertisement $advertisement, array $data)
    {
        $advertisement->update($data);
        return $advertisement;
    }

    public function delete(Advertisement $advertisement)
    {
        return $advertisement->delete();
    }
}