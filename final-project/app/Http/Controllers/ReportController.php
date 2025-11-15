<?php

namespace App\Http\Controllers;


use App\Services\ReportService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportController extends Controller
{
    protected $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    public function indexMaintenance(Request $request)
    {
        // استلام التواريخ من الطلب
        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : now()->startOfMonth(); // افتراض: من بداية هذا الشهر
        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : now(); // افتراض: حتى الآن

        $maintenance_report = $this->reportService->MaintenanceReport($startDate, $endDate);

        return response()->json([
            'status' => true,
            'message' => 'maintenance report fetched successfully',
            'data' => $maintenance_report
        ]);

    }



    public function indexEvaluation(Request $request)
    {
        // تحديد الفترة الزمنية
        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : now()->startOfMonth();

        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : now();

        $evaluation_report = $this->reportService->EvaluationReport($startDate, $endDate);

        return response()->json([
            'status' => true,
            'message' => 'evaluation report fetched successfully',
            'data' => $evaluation_report
        ]);

    }



    public function indexProperties(Request $request)
    {
        // استقبال التواريخ أو تعيين القيم الافتراضية
        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : now()->startOfMonth();

        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : now();

        $properties_report = $this->reportService->PropertiesReport($startDate, $endDate);

        return response()->json([
            'status' => true,
            'message' => 'properties report fetched successfully',
            'data' => $properties_report
        ]);

    }


    public function getMonthlySalesAndRentReport(int $year ,int $month)
    {

        $statistics = $this->reportService->getStatistics($year, $month);

        return response()->json([
            'status' => true,
            'message' => 'Statistics for properties fetched successfully',
            'data' => $statistics
        ]);

    }

}
