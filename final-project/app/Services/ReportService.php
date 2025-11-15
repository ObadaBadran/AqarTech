<?php


namespace App\Services;


use App\Repositories\ReportRepository;
use Carbon\Carbon;

class ReportService
{
    protected $reportRepository;

    public function __construct(ReportRepository $reportRepository)
    {
        $this->reportRepository = $reportRepository;
    }

    public function MaintenanceReport($startDate, $endDate)
    {
        return $this->reportRepository->MaintenanceReport($startDate, $endDate);
    }


    public function EvaluationReport($startDate, $endDate)
    {
        return $this->reportRepository->EvaluationReport($startDate, $endDate);
    }

    public function PropertiesReport($startDate, $endDate)
    {
        return $this->reportRepository->PropertiesReport($startDate, $endDate);
    }


    public function getStatistics(int $year,int $month)
    {

        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endOfMonth = Carbon::createFromDate($year, $month, 1)->endOfMonth();

        $weekRanges = [];
        for ($i = 0; $i < 4; $i++) {
            $start = $startOfMonth->copy()->addDays($i * 7);
            $end = ($i == 3) ? $endOfMonth : $start->copy()->addDays(6);
            $weekRanges[] = [$start, $end];
        }

        return $this->reportRepository->getStatistics($weekRanges);
    }

}
