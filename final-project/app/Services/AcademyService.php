<?php


namespace App\Services;

use App\Models\Academy;
use Illuminate\Http\Request;
use App\Repositories\AcademyRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;


class AcademyService
{
    protected $academyRepo;

    public function __construct(AcademyRepository $academyRepo)
    {
        $this->academyRepo = $academyRepo;
    }

 public function addAcademy($request)
{
    $pathToPdf = null;

    if ($request->hasFile('pdf')) {
        $filenameWithExt = $request->file('pdf')->getClientOriginalName();
        $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
        $extension = $request->file('pdf')->getClientOriginalExtension();
        $filenameToStore = Str::slug($filename) . '_' . time() . '.' . $extension;

        $request->file('pdf')->storeAs('pdfs', $filenameToStore, 'public');
        $pathToPdf = 'storage/pdfs/' . $filenameToStore;
    }

    
    $academy = $this->academyRepo->addAcademy($request, $pathToPdf);

   
    if ($academy && $academy->pdf) {
        $fileName = basename($academy->pdf);
        $academy->pdf = asset('storage/pdfs/' . rawurlencode($fileName));
    }

    return $academy; 
}

    public function deleteAcademy($id)
    {
        $academy = $this->academyRepo->getById($id);
        return $this->academyRepo->delete($academy);
    }

 public function updateAcademy($request, $id)
{
    $academy = $this->academyRepo->getById($id);
    $AcademyUpdateData = [];

    if ($request->has('article')) {
        $article = trim($request->input('article'));
        if ($article !== '') {
            $AcademyUpdateData['article'] = $article;
        }
    }

    if ($request->hasFile('pdf')) {
        $filename = pathinfo($request->file('pdf')->getClientOriginalName(), PATHINFO_FILENAME);
        $extension = $request->file('pdf')->getClientOriginalExtension();
        $filenameToStore = \Illuminate\Support\Str::slug($filename) . '_' . time() . '.' . $extension;

        
        $request->file('pdf')->move(public_path('pdfs'), $filenameToStore);

        
        $AcademyUpdateData['pdf'] = 'storage/pdfs/' . $filenameToStore;
    }

    if (!empty($AcademyUpdateData)) {
        $academy->update($AcademyUpdateData);
        $academy->refresh();
    }

    
    if ($academy->pdf) {
        $fileName = basename($academy->pdf);
        $academy->pdf = asset('storage/pdfs/' . rawurlencode($fileName));
    } else {
        $academy->pdf = null;
    }

    return $academy;
}



   public function getAllAcademy()
{
    $academies = $this->academyRepo->getAll();

    
    $formatted = $academies->map(function ($academy) {
        if ($academy->pdf) {
            $fileName = basename($academy->pdf);
            $academy->pdf = asset('storage/pdfs/' . rawurlencode($fileName));
        } else {
            $academy->pdf = null; 
        }
        return $academy;
    });

    return $formatted;
}
}
