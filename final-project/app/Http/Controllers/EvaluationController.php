<?php

namespace App\Http\Controllers;

use App\Services\EvaluationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EvaluationController extends Controller
{
    protected $evaluationService;

    public function __construct(EvaluationService $evaluationService)
    {
        $this->evaluationService = $evaluationService;
    }

    // ✅ إضافة تقييم جديد
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'credibility_rating' => 'required|integer|between:1,5',
            'service_quality_rating' => 'required|integer|between:1,5',
            'recommendation' => 'nullable|string|min:5',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $evaluation = $this->evaluationService->addEvaluation($request->all());

        return response()->json([
            'message' => 'Evaluation added successfully.',
            'evaluation' => $evaluation,
        ]);
    }

    // ✅ تعديل تقييم
    public function update(Request $request, $id)
    {
        $updatedEvaluation = $this->evaluationService->updateEvaluation($request->all(), $id);
        if ($updatedEvaluation === false) {
            return response()->json(['message' => 'Unauthorized. This evaluation is not yours.'], 403);
        }

        return response()->json([
            'message' => 'Evaluation updated successfully',
            'evaluation' => $updatedEvaluation,
        ]);
    }

    // ✅ حذف تقييم
    public function destroy($id)
    {
        $deleted = $this->evaluationService->deleteEvaluation($id);
        if ($deleted === false) {
            return response()->json(['message' => 'Unauthorized. This evaluation is not yours.'], 403);
        }

        return response()->json(['message' => 'Evaluation deleted successfully.']);
    }

    // ✅ جلب تقييمات المستخدم الحالي
    public function fetch()
    {
        $evaluation = $this->evaluationService->getEvaluation();

        if ($evaluation->isEmpty()) {
            return response()->json([
                'message' => 'No evaluation found for you',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Evaluation fetched successfully',
            'data' => $evaluation
        ]);
    }

    // ✅ جلب كل التقييمات (للمشرف مثلاً)
    public function show()
    {
        $evaluation = $this->evaluationService->getAllEvaluation();

        return response()->json([
            'status' => true,
            'message' => 'All evaluations fetched successfully',
            'data' => $evaluation
        ]);
    }
}
