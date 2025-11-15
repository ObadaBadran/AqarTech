<?php

namespace App\Http\Controllers;

use App\Services\SmartRecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RecommendationController extends Controller
{
    protected $recommendationService;

    public function __construct(SmartRecommendationService $recommendationService)
    {
        $this->recommendationService = $recommendationService;
    }

    /**
     * الحصول على اقتراحات مخصصة للزبون
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPersonalizedRecommendations(Request $request)
    {
        try {
            // التحقق من المصادقة
            if (!auth()->check()) {
                return response()->json([
                    'status' => false,
                    'message' => 'يجب تسجيل الدخول أولاً'
                ], 401);
            }

            // الحصول على معرف الزبون
            $user = auth()->user();
            $customer = $user->customer;

            if (!$customer) {
                return response()->json([
                    'status' => false,
                    'message' => 'لم يتم العثور على بيانات الزبون'
                ], 404);
            }

            // الحصول على جميع الاقتراحات مع التفضيلات
            $result = $this->recommendationService
                ->getPersonalizedRecommendations($customer->id);

            // تنسيق البيانات للإرجاع
            $formattedRecommendations = $result['properties']->map(function ($property) {
                return [
                    'id' => $property->id,
                    'name' => $property->name,
                    'location' => $property->location,
                    'area' => $property->area,
                    'rooms' => $property->rooms,
                    'floor' => $property->floor,
                    'price' => $property->price,
                    'type' => $property->type,
                    'deal_type' => $property->deal_type,
                    'status' => $property->status,
                    'image_url' => $property->image_url,
                    'ownership_pdf_url' => $property->ownership_pdf_url,
                    'created_at' => $property->created_at,
                    'updated_at' => $property->updated_at
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'تم جلب الاقتراحات المخصصة بنجاح',
                'data' => [
                    'recommendations' => $formattedRecommendations,
                    'total_count' => $formattedRecommendations->count(),
                    'customer_id' => $customer->id,
                    'timestamp' => now()->toISOString(),
                    'user_preferences' => $result['preferences'],
                    'scoring_details' => $result['scoring_details'] ?? []
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in RecommendationController: ' . $e->getMessage());
            
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب الاقتراحات',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي'
            ], 500);
        }
    }

    /**
     * تفعيل/إلغاء تفعيل الاقتراحات الذكية
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleSmartRecommendations(Request $request)
    {
        try {
            if (!auth()->check()) {
                return response()->json([
                    'status' => false,
                    'message' => 'يجب تسجيل الدخول أولاً'
                ], 401);
            }

            $user = auth()->user();
            $customer = $user->customer;

            if (!$customer) {
                return response()->json([
                    'status' => false,
                    'message' => 'لم يتم العثور على بيانات الزبون'
                ], 404);
            }

            $action = $request->get('action', 'enable'); // enable أو disable

            if ($action === 'enable') {
                // تفعيل الاقتراحات الذكية
                $message = 'تم تفعيل الاقتراحات الذكية بنجاح';
                
                // يمكن إضافة منطق إضافي هنا مثل:
                // - تحديث حالة المستخدم
                // - إرسال إشعار
                // - تسجيل النشاط
                
            } else {
                // إلغاء تفعيل الاقتراحات الذكية
                $message = 'تم إلغاء تفعيل الاقتراحات الذكية';
            }

            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => [
                    'customer_id' => $customer->id,
                    'smart_recommendations_enabled' => $action === 'enable',
                    'timestamp' => now()->toISOString()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in toggleSmartRecommendations: ' . $e->getMessage());
            
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تحديث حالة الاقتراحات الذكية',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي'
            ], 500);
        }
    }

    /**
     * الحصول على إحصائيات الاقتراحات للزبون
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRecommendationStats(Request $request)
    {
        try {
            if (!auth()->check()) {
                return response()->json([
                    'status' => false,
                    'message' => 'يجب تسجيل الدخول أولاً'
                ], 401);
            }

            $user = auth()->user();
            $customer = $user->customer;

            if (!$customer) {
                return response()->json([
                    'status' => false,
                    'message' => 'لم يتم العثور على بيانات الزبون'
                ], 404);
            }

            // جلب إحصائيات المشاهدات
            $totalViews = \App\Models\PropertyView::where('customer_id', $customer->id)->count();
            $recentViews = \App\Models\PropertyView::where('customer_id', $customer->id)
                ->where('viewed_at', '>=', now()->subDays(30))
                ->count();

            // جلب التفضيلات
            $preferences = \App\Models\CustomerPreference::where('customer_id', $customer->id)->first();

            $stats = [
                'total_property_views' => $totalViews,
                'recent_views_last_30_days' => $recentViews,
                'has_preferences' => $preferences ? true : false,
                'preferences_last_updated' => $preferences ? $preferences->last_updated : null,
                'smart_recommendations_ready' => $totalViews >= 5 // يحتاج على الأقل 5 مشاهدات
            ];

            return response()->json([
                'status' => true,
                'message' => 'تم جلب الإحصائيات بنجاح',
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getRecommendationStats: ' . $e->getMessage());
            
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب الإحصائيات',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي'
            ], 500);
        }
    }

    /**
     * اختبار حساب النقاط (للتصحيح فقط)
     */
    public function debugScoring(Request $request)
    {
        try {
            if (!auth()->check()) {
                return response()->json([
                    'status' => false,
                    'message' => 'يجب تسجيل الدخول أولاً'
                ], 401);
            }

            $user = auth()->user();
            $customer = $user->customer;

            if (!$customer) {
                return response()->json([
                    'status' => false,
                    'message' => 'لم يتم العثور على بيانات الزبون'
                ], 404);
            }

            $debugInfo = $this->recommendationService->debugScoring($customer->id);

            return response()->json([
                'status' => true,
                'message' => 'تم جلب معلومات التصحيح بنجاح',
                'data' => $debugInfo
            ]);

        } catch (\Exception $e) {
            Log::error('Error in debugScoring: ' . $e->getMessage());
            
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب معلومات التصحيح',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي'
            ], 500);
        }
    }
}
