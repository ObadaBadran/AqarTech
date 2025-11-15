<?php


namespace App\Repositories;


use App\Models\Academy;
use Illuminate\Support\Facades\Auth;

class AcademyRepository
{

    public function addAcademy($request,$pathToPdf)
    {
        $academy = Academy::create([
            'pdf' => $pathToPdf,
            'article' => $request['article'],
            'user_id' => Auth::id(),
        ]);

        
         $fileName = basename($academy->pdf);
         $academy->pdf = asset('storage/pdfs/' . rawurlencode($fileName));

        return $academy;
    }

    public function getById($id)
    {
        return Academy::findOrFail($id);
    }

    public function getAll()
    {
        return Academy::all();
    }

    public function delete(Academy $academy)
    {
        return $academy->delete();
    }

    public function updateAcademy(Academy $academy, array $data)
{
    $academy->update($data);

  
    if (!empty($data['pdf'])) {
        $fileName = basename($academy->pdf);
        $academy->pdf = asset('storage/pdfs/' . rawurlencode($fileName));
    }

    return $academy;
}
}
