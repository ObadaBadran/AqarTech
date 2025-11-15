<?php

namespace App\Http\Controllers;

use App\Models\Academy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Log;
use App\Services\AcademyService;

class AcademyController extends Controller
{
    use AuthorizesRequests;
    protected $academyService;

    public function __construct(AcademyService $academyService)
    {
        $this->academyService = $academyService;
    }

    public function addAcademy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'pdf' => 'nullable|file|mimes:pdf|max:5120',
            'article' => 'nullable|string|min:10',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $academy = $this->academyService->addAcademy($request);

        return response()->json([
            'message' => 'Academy created successfully.',
            'academy' => $academy
        ]);

    }


    public function show()
    {
        $academy = $this->academyService->getAllAcademy();
        return response()->json([
            'status' => true,
            'message' => 'academy fetched successfully',
            'data' => $academy
        ]);
    }


    public function update(Request $request, $id)
    {

        $validator = Validator::make($request->all(), [
            'pdf' => 'nullable|file|mimes:pdf|max:5120',
            'article' => 'nullable|string|min:10',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $updatedAcademy = $this->academyService->updateAcademy($request,$id);


        return response()->json([
            'message' => 'Academy updated successfully.',
            'academy' => $updatedAcademy
        ]);
    }


    public function destroy($id)
    {
        $this->academyService->deleteAcademy($id);
        return response()->json(['message' => 'Academy deleted successfully']);

    }

   

public function downloadPdf($filename)
{
    $filePath = public_path('storage/pdfs/' . $filename);


    if (!file_exists($filePath)) {
        abort(404, 'File not found.');
    }

    return response()->file($filePath, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'inline; filename="' . $filename . '"',
    ]);
}


}
