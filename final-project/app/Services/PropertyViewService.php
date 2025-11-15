<?php

namespace App\Services;

use App\Models\PropertyView;
use App\Models\Property;
use Illuminate\Support\Facades\Log;

class PropertyViewService
{
    /**
     * تسجيل مشاهدة عقار مع زيادة العداد
     */
    public function recordPropertyView($customerId, $propertyId, $duration = null, $interactionType = 'view')
    {
        try {
            // البحث عن مشاهدة موجودة
            $existingView = PropertyView::where('customer_id', $customerId)
                ->where('property_id', $propertyId)
                ->first();

            if ($existingView) {
                // زيادة العداد وتحديث الوقت
                $existingView->view_count = $existingView->view_count + 1;
                $existingView->viewed_at = now();
                $existingView->view_duration = $duration;
                $existingView->interaction_type = $interactionType;
                $existingView->save();

                Log::info("Property view count increased for customer {$customerId}, property {$propertyId}. Old count: " . ($existingView->view_count - 1) . ", New count: {$existingView->view_count}");
                
                return [
                    'success' => true,
                    'action' => 'updated',
                    'old_count' => $existingView->view_count - 1,
                    'new_count' => $existingView->view_count,
                    'message' => 'تم تحديث عدد المشاهدات'
                ];
            } else {
                // إنشاء مشاهدة جديدة
                $newView = PropertyView::create([
                    'customer_id' => $customerId,
                    'property_id' => $propertyId,
                    'viewed_at' => now(),
                    'view_duration' => $duration,
                    'interaction_type' => $interactionType,
                    'view_count' => 1
                ]);

                Log::info("New property view recorded for customer {$customerId}, property {$propertyId}. Count: 1");
                
                return [
                    'success' => true,
                    'action' => 'created',
                    'new_count' => 1,
                    'message' => 'تم إنشاء مشاهدة جديدة'
                ];
            }

        } catch (\Exception $e) {
            Log::error('Error recording property view: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * الحصول على إحصائيات المشاهدات للزبون
     */
    public function getCustomerViewStats($customerId)
    {
        try {
            $totalViews = PropertyView::where('customer_id', $customerId)->sum('view_count');
            $uniqueProperties = PropertyView::where('customer_id', $customerId)->count();
            $recentViews = PropertyView::where('customer_id', $customerId)
                ->where('viewed_at', '>=', now()->subDays(30))
                ->sum('view_count');

            return [
                'total_views' => $totalViews,
                'unique_properties_viewed' => $uniqueProperties,
                'recent_views_last_30_days' => $recentViews
            ];

        } catch (\Exception $e) {
            Log::error('Error getting customer view stats: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * الحصول على العقارات الأكثر مشاهدة للزبون
     */
    public function getMostViewedProperties($customerId, $limit = 10)
    {
        try {
            return PropertyView::where('customer_id', $customerId)
                ->with('property')
                ->orderBy('view_count', 'desc')
                ->limit($limit)
                ->get();

        } catch (\Exception $e) {
            Log::error('Error getting most viewed properties: ' . $e->getMessage());
            return collect();
        }
    }
}
