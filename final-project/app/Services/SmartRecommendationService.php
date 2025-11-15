<?php

namespace App\Services;

use App\Models\Property;
use App\Models\CustomerPreference;
use App\Models\PropertyView;
use Illuminate\Support\Facades\DB;

class SmartRecommendationService
{
    /**
     * الحصول على اقتراحات مخصصة للزبون (بدون limit)
     */
    public function getPersonalizedRecommendations($customerId)
    {
        try {
            // 1. تحليل سلوك المستخدم وتحديث تفضيلاته
            $this->analyzeAndUpdatePreferences($customerId);
            
            // 2. جلب التفضيلات المحدثة
            $preferences = CustomerPreference::where('customer_id', $customerId)->first();
            
            if (!$preferences) {
                // إذا لم تكن هناك تفضيلات، إرجاع عقارات عشوائية
                return [
                    'properties' => Property::where('status', 'available')->inRandomOrder()->get(),
                    'scoring_details' => [],
                    'preferences' => null
                ];
            }
            
            // 3. جلب العقارات المتاحة
            $properties = Property::where('status', 'available')->get();
            
            // 4. حساب نقاط التطابق لكل عقار مع إضافة نقاط إضافية للعقارات الأكثر مشاهدة
            $scoredProperties = $properties->map(function ($property) use ($preferences, $customerId) {
                $baseScore = $this->calculatePropertyScore($property, $preferences);
                
                // إضافة نقاط إضافية للعقارات الأكثر مشاهدة
                $viewBonus = $this->calculateViewBonus($property->id, $customerId);
                
                $finalScore = $baseScore + $viewBonus;
                
                \Log::info("Property {$property->id} scoring: base={$baseScore}, view_bonus={$viewBonus}, final={$finalScore}");
                
                return [
                    'property' => $property,
                    'base_score' => $baseScore,
                    'view_bonus' => $viewBonus,
                    'final_score' => $finalScore
                ];
            });
            
            // 5. ترتيب العقارات حسب النقاط النهائية (الأعلى أولاً)
            $scoredProperties = $scoredProperties->sortByDesc('final_score');
            
            // 6. إرجاع جميع العقارات مرتبة حسب النقاط مع التفضيلات
            return [
                'properties' => $scoredProperties->pluck('property'),
                'scoring_details' => $scoredProperties->map(function ($item) {
                    return [
                        'property_id' => $item['property']->id,
                        'base_score' => $item['base_score'],
                        'view_bonus' => $item['view_bonus'],
                        'final_score' => $item['final_score']
                    ];
                }),
                'preferences' => [
                    'price_range' => [
                        'min' => $preferences->preferred_price_min,
                        'max' => $preferences->preferred_price_max
                    ],
                    'area_range' => [
                        'min' => $preferences->preferred_area_min,
                        'max' => $preferences->preferred_area_max
                    ],
                    'preferred_rooms' => $preferences->preferred_rooms,
                    'preferred_floor' => $preferences->preferred_floor,
                    'preferred_type' => $preferences->preferred_type,
                    'preferred_deal_type' => $preferences->preferred_deal_type,
                    'last_updated' => $preferences->last_updated
                ]
            ];
            
        } catch (\Exception $e) {
            \Log::error('Error in SmartRecommendationService: ' . $e->getMessage());
            return [
                'properties' => collect(),
                'scoring_details' => [],
                'preferences' => null
            ];
        }
    }
    
    /**
     * تحليل سلوك المستخدم وتحديث تفضيلاته
     */
    private function analyzeAndUpdatePreferences($customerId)
    {
        try {
            // جلب المشاهدات مع مراعاة العداد (الأكثر مشاهدة أولاً)
            $recentViews = PropertyView::where('customer_id', $customerId)
                ->with('property')
                ->orderBy('view_count', 'desc')  // ترتيب حسب عدد المشاهدات
                ->orderBy('viewed_at', 'desc')   // ثم حسب آخر مشاهدة
                ->limit(50)                      // زيادة العدد ليشمل المزيد من العقارات
                ->get();
            
            \Log::info("Analyzing preferences for customer {$customerId}. Found {$recentViews->count()} views");
            
            if ($recentViews->isEmpty()) {
                \Log::info("No views found for customer {$customerId}");
                return;
            }
            
            // استخراج البيانات مع مراعاة العداد (وزن أكبر للعقارات الأكثر مشاهدة)
            $prices = $this->extractWeightedValues($recentViews, 'property.price');
            $areas = $this->extractWeightedValues($recentViews, 'property.area');
            $rooms = $this->extractWeightedValues($recentViews, 'property.rooms');
            $floors = $this->extractWeightedValues($recentViews, 'property.floor');
            $types = $this->extractWeightedValues($recentViews, 'property.type');
            $dealTypes = $this->extractWeightedValues($recentViews, 'property.deal_type');
            
            \Log::info("Extracted data for customer {$customerId}: prices={$prices->count()}, areas={$areas->count()}, rooms={$rooms->count()}");
            
            // إنشاء أو تحديث التفضيلات
            $preferences = CustomerPreference::firstOrCreate(['customer_id' => $customerId]);
            
            // تحديث التفضيلات بناءً على السلوك
            if ($prices->count() > 0) {
                $preferences->preferred_price_min = $prices->min();
                $preferences->preferred_price_max = $prices->max();
                \Log::info("Updated price preferences: min={$preferences->preferred_price_min}, max={$preferences->preferred_price_max}");
            }
            
            if ($areas->count() > 0) {
                $preferences->preferred_area_min = $areas->min();
                $preferences->preferred_area_max = $areas->max();
                \Log::info("Updated area preferences: min={$preferences->preferred_area_min}, max={$preferences->preferred_area_max}");
            }
            
            if ($rooms->count() > 0) {
                $preferences->preferred_rooms = $this->getMostFrequentValue($rooms);
                \Log::info("Updated rooms preference: {$preferences->preferred_rooms}");
            }
            
            if ($floors->count() > 0) {
                $preferences->preferred_floor = $this->getMostFrequentValue($floors);
                \Log::info("Updated floor preference: {$preferences->preferred_floor}");
            }
            
            if ($types->count() > 0) {
                $preferences->preferred_type = $this->getMostFrequentValue($types);
                \Log::info("Updated type preference: {$preferences->preferred_type}");
            }
            
            if ($dealTypes->count() > 0) {
                $preferences->preferred_deal_type = $this->getMostFrequentValue($dealTypes);
                \Log::info("Updated deal type preference: {$preferences->preferred_deal_type}");
            }
            
            $preferences->last_updated = now();
            $preferences->save();
            
            \Log::info("Preferences updated successfully for customer {$customerId}");
            
        } catch (\Exception $e) {
            \Log::error('Error updating preferences: ' . $e->getMessage());
        }
    }
    
    /**
     * حساب نقاط التطابق للعقار
     */
    private function calculatePropertyScore($property, $preferences)
    {
        $score = 0;
        
        // السعر (أولوية عالية - 40%)
        $priceScore = $this->calculatePriceScore($property->price, $preferences);
        $score += $priceScore * 0.4;
        
        // المساحة (أولوية عالية - 35%)
        $areaScore = $this->calculateAreaScore($property->area, $preferences);
        $score += $areaScore * 0.35;
        
        // الغرف (أولوية متوسطة - 15%)
        $roomsScore = $this->calculateRoomsScore($property->rooms, $preferences);
        $score += $roomsScore * 0.15;
        
        // الطابق (أولوية منخفضة - 10%)
        $floorScore = $this->calculateFloorScore($property->floor, $preferences);
        $score += $floorScore * 0.1;
        
        return round($score, 2);
    }
    
    /**
     * حساب نقاط السعر
     */
    private function calculatePriceScore($propertyPrice, $preferences)
    {
        if (!$preferences->preferred_price_min || !$preferences->preferred_price_max) {
            return 50; // قيمة متوسطة إذا لم تكن هناك تفضيلات
        }
        
        $preferredMin = $preferences->preferred_price_min;
        $preferredMax = $preferences->preferred_price_max;
        
        // تطابق مثالي
        if ($propertyPrice >= $preferredMin && $propertyPrice <= $preferredMax) {
            return 100;
        }
        
        // حساب المسافة من النطاق المفضل
        $distance = min(
            abs($propertyPrice - $preferredMin),
            abs($propertyPrice - $preferredMax)
        );
        
        // تحويل المسافة إلى نقاط (0-100)
        $maxDistance = max($preferredMin, $preferredMax) * 0.5;
        $score = max(0, 100 - ($distance / $maxDistance) * 100);
        
        return $score;
    }
    
    /**
     * حساب نقاط المساحة
     */
    private function calculateAreaScore($propertyArea, $preferences)
    {
        if (!$preferences->preferred_area_min || !$preferences->preferred_area_max) {
            return 50;
        }
        
        $preferredMin = $preferences->preferred_area_min;
        $preferredMax = $preferences->preferred_area_max;
        
        if ($propertyArea >= $preferredMin && $propertyArea <= $preferredMax) {
            return 100;
        }
        
        $distance = min(
            abs($propertyArea - $preferredMin),
            abs($propertyArea - $preferredMax)
        );
        
        $maxDistance = max($preferredMin, $preferredMax) * 0.5;
        $score = max(0, 100 - ($distance / $maxDistance) * 100);
        
        return $score;
    }
    
    /**
     * حساب نقاط الغرف
     */
    private function calculateRoomsScore($propertyRooms, $preferences)
    {
        if (!$preferences->preferred_rooms) {
            return 50;
        }
        
        $preferredRooms = $preferences->preferred_rooms;
        
        if ($propertyRooms == $preferredRooms) {
            return 100;
        }
        
        $difference = abs($propertyRooms - $preferredRooms);
        
        if ($difference == 1) {
            return 80;
        } elseif ($difference == 2) {
            return 60;
        } else {
            return max(0, 100 - ($difference * 20));
        }
    }
    
    /**
     * حساب نقاط الطابق
     */
    private function calculateFloorScore($propertyFloor, $preferences)
    {
        if (!$preferences->preferred_floor) {
            return 50;
        }
        
        $preferredFloor = $preferences->preferred_floor;
        
        if ($propertyFloor == $preferredFloor) {
            return 100;
        }
        
        $difference = abs($propertyFloor - $preferredFloor);
        
        if ($difference == 1) {
            return 80;
        } elseif ($difference == 2) {
            return 60;
        } else {
            return max(0, 100 - ($difference * 15));
        }
    }
    
    /**
     * استخراج القيم مع مراعاة عداد المشاهدات (وزن أكبر للعقارات الأكثر مشاهدة)
     */
    private function extractWeightedValues($views, $propertyField)
    {
        $weightedValues = collect();
        
        foreach ($views as $view) {
            $value = data_get($view, $propertyField);
            $viewCount = $view->view_count;
            
            // إضافة القيمة بعدد مرات المشاهدة (وزن أكبر للعقارات الأكثر مشاهدة)
            for ($i = 0; $i < $viewCount; $i++) {
                $weightedValues->push($value);
            }
        }
        
        return $weightedValues->filter();
    }

    /**
     * حساب نقاط إضافية للعقارات الأكثر مشاهدة
     */
    private function calculateViewBonus($propertyId, $customerId)
    {
        try {
            $view = PropertyView::where('customer_id', $customerId)
                ->where('property_id', $propertyId)
                ->first();
            
            if (!$view) {
                return 0; // لا توجد مشاهدة
            }
            
            // كل مشاهدة تضيف 25 نقطة (بدون حد أقصى)
            $bonus = $view->view_count * 25;
            
            // إضافة نقاط إضافية للمشاهدات الحديثة
            $daysSinceLastView = now()->diffInDays($view->viewed_at);
            if ($daysSinceLastView <= 1) {
                $bonus += 60; // مشاهدة اليوم
            } elseif ($daysSinceLastView <= 3) {
                $bonus += 45; // مشاهدة حديثة جداً
            } elseif ($daysSinceLastView <= 7) {
                $bonus += 35; // مشاهدة حديثة
            } elseif ($daysSinceLastView <= 30) {
                $bonus += 20; // مشاهدة خلال الشهر
            }
            
            \Log::info("View bonus for property {$propertyId}: count={$view->view_count}, days={$daysSinceLastView}, bonus={$bonus}");
            
            return $bonus;
            
        } catch (\Exception $e) {
            \Log::error('Error calculating view bonus: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * دالة اختبار لمعرفة تفاصيل النقاط
     */
    public function debugScoring($customerId)
    {
        try {
            \Log::info("Starting debug scoring for customer {$customerId}");
            
            $this->analyzeAndUpdatePreferences($customerId);
            $preferences = CustomerPreference::where('customer_id', $customerId)->first();
            
            if (!$preferences) {
                \Log::info("No preferences found for customer {$customerId}");
                return ['message' => 'لا توجد تفضيلات'];
            }
            
            \Log::info("Preferences found for customer {$customerId}: " . json_encode($preferences->toArray()));
            
            $properties = Property::where('status', 'available')->limit(15)->get();
            $debugInfo = [];
            
            foreach ($properties as $property) {
                $baseScore = $this->calculatePropertyScore($property, $preferences);
                $viewBonus = $this->calculateViewBonus($property->id, $customerId);
                $finalScore = $baseScore + $viewBonus;
                
                $debugInfo[] = [
                    'property_id' => $property->id,
                    'property_name' => $property->name,
                    'price' => $property->price,
                    'area' => $property->area,
                    'rooms' => $property->rooms,
                    'floor' => $property->floor,
                    'type' => $property->type,
                    'deal_type' => $property->deal_type,
                    'base_score' => $baseScore,
                    'view_bonus' => $viewBonus,
                    'final_score' => $finalScore
                ];
                
                \Log::info("Property {$property->id} scoring: base={$baseScore}, view_bonus={$viewBonus}, final={$finalScore}");
            }
            
            // ترتيب حسب النقاط النهائية
            usort($debugInfo, function($a, $b) {
                return $b['final_score'] <=> $a['final_score'];
            });
            
            \Log::info("Debug scoring completed for customer {$customerId}. Top property: ID={$debugInfo[0]['property_id']}, Score={$debugInfo[0]['final_score']}");
            
            return [
                'preferences' => [
                    'price_range' => [$preferences->preferred_price_min, $preferences->preferred_price_max],
                    'area_range' => [$preferences->preferred_area_min, $preferences->preferred_area_max],
                    'preferred_rooms' => $preferences->preferred_rooms,
                    'preferred_floor' => $preferences->preferred_floor,
                    'preferred_type' => $preferences->preferred_type,
                    'preferred_deal_type' => $preferences->preferred_deal_type
                ],
                'debug_info' => $debugInfo,
                'total_properties_analyzed' => count($debugInfo),
                'top_property' => $debugInfo[0] ?? null
            ];
            
        } catch (\Exception $e) {
            \Log::error('Error in debugScoring: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * الحصول على القيمة الأكثر تكراراً
     */
    private function getMostFrequentValue($collection)
    {
        $counts = $collection->countBy();
        return $counts->sortDesc()->keys()->first();
    }
}
