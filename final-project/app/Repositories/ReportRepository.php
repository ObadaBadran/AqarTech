<?php


namespace App\Repositories;


use App\Models\Contract;
use App\Models\Evaluation;
use App\Models\Maintenance;
use App\Models\Property;
use App\Models\Request;

class ReportRepository
{

    public function MaintenanceReport($startDate , $endDate)
    {
        $data = [];

        // فلترة الطلبات خلال الفترة المحددة
        $maintenances = Maintenance::whereBetween('created_at', [$startDate, $endDate]);

        // إحصائيات
        $total = $maintenances->count();
        $completed = (clone $maintenances)->where('status', 'completed')->count();
        $inProgress = (clone $maintenances)->where('status', 'in_progress')->count();
        $pending = (clone $maintenances)->where('status', 'pending')->count();


        $data['total_requests'] = $total;
        $data['pending_requests'] = $pending;
        $data['in_progress_requests'] = $inProgress;
        $data['completed_requests'] = $completed;
        $data['from'] =  $startDate->toDateString();
        $data['to'] = $endDate->toDateString();

        return $data ;
    }



    public function EvaluationReport($startDate , $endDate)
    {
        $data = [];

        // جلب التقييمات خلال الفترة
        $evaluations = Evaluation::whereBetween('created_at', [$startDate, $endDate]);

        // الحسابات
        $total = $evaluations->count();
        $avgCredibility = round($evaluations->avg('credibility_rating'), 2);
        $avgServiceQuality = round($evaluations->avg('service_quality_rating'), 2);


        $data['total_evaluations'] = $total;
        $data['average_credibility_rating'] = $avgCredibility;
        $data['average_service_quality_rating'] = $avgServiceQuality;
        $data['from'] =  $startDate->toDateString();
        $data['to'] = $endDate->toDateString();

        return $data ;



    }



    public function PropertiesReport($startDate , $endDate)
    {
        $data = [];

        // استخراج العقارات المُضافة ضمن الفترة
        $properties = Property::whereBetween('created_at', [$startDate, $endDate]);

        // إحصائيات
        $total = $properties->count();

        $sold = Contract::where('status', 'approved')
            ->whereHas('request', function ($query) {
                $query->where('status', 'approved')
                    ->where('request_type', 'buy');
            })
            ->count();

        $rented = Contract::where('status', 'approved')
            ->whereHas('request', function ($query) {
                $query->where('status', 'approved')
                    ->where('request_type', 'rent');
            })
            ->count();

        $data['total_properties'] = $total;
        $data['Sold_Properties'] = $sold;
        $data['Rented_Properties'] = $rented;
        $data['from'] =  $startDate->toDateString();
        $data['to'] = $endDate->toDateString();

        return $data ;


    }


    public function getStatistics(array $weekRanges)
    {
        $data = [];

        foreach ($weekRanges as $index => [$weekStart, $weekEnd]) {
            $sold = Contract::where('status', 'approved')
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->whereHas('request', function ($query) {
                    $query->where('status', 'approved')
                        ->where('request_type', 'buy');
                })->count();

            $rented = Contract::where('status', 'approved')
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->whereHas('request', function ($query) {
                    $query->where('status', 'approved')
                        ->where('request_type', 'rent');
                })->count();

            $data[] = [
                'week' => 'الأسبوع ' . ($index + 1),
                'from' => $weekStart->toDateString(),
                'to' => $weekEnd->toDateString(),
                'sold' => $sold,
                'rented' => $rented,
            ];
        }

        return $data;

    }

}



