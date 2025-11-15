<?php

namespace App\Http\Controllers;

use App\Services\PropertyViewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PropertyViewController extends Controller
{
    protected $propertyViewService;

    public function __construct(PropertyViewService $propertyViewService)
    {
        $this->propertyViewService = $propertyViewService;
    }

    /**
     * تسجيل مشاهدة عقار
     */
    public function recordView(Request $request)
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

            $request->validate([
                'property_id' => 'required|exists:properties,id',
                'duration' => 'nullable|integer',
                'interaction_type' => 'nullable|string|in:view,like,share,contact'
            ]);

            $result = $this->propertyViewService->recordPropertyView(
                $customer->id,
                $request->property_id,
                $request->duration,
                $request->interaction_type ?? 'view'
            );

            if ($result['success']) {
                return response()->json([
                    'status' => true,
                    'message' => $result['message'],
                    'data' => [
                        'customer_id' => $customer->id,
                        'property_id' => $request->property_id,
                        'action' => $result['action'],
                        'old_count' => $result['old_count'] ?? null,
                        'new_count' => $result['new_count'],
                        'timestamp' => now()->toISOString()
                    ]
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'حدث خطأ أثناء تسجيل المشاهدة',
                    'error' => $result['error'] ?? 'خطأ غير معروف'
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Error in PropertyViewController::recordView: ' . $e->getMessage());
            
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تسجيل المشاهدة',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي'
            ], 500);
        }
    }

    /**
     * الحصول على إحصائيات المشاهدات للزبون
     */
    public function getViewStats(Request $request)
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

            $stats = $this->propertyViewService->getCustomerViewStats($customer->id);

            if ($stats) {
                return response()->json([
                    'status' => true,
                    'message' => 'تم جلب الإحصائيات بنجاح',
                    'data' => $stats
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'حدث خطأ أثناء جلب الإحصائيات'
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Error in PropertyViewController::getViewStats: ' . $e->getMessage());
            
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب الإحصائيات',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي'
            ], 500);
        }
    }

    /**
     * معرفة عدد مرات مشاهدة عقار معين
     */
    public function getPropertyViewCount(Request $request)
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

            $request->validate([
                'property_id' => 'required|exists:properties,id'
            ]);

            $propertyId = $request->property_id;
            
            // البحث عن المشاهدة
            $view = \App\Models\PropertyView::where('customer_id', $customer->id)
                ->where('property_id', $propertyId)
                ->first();

            if (!$view) {
                return response()->json([
                    'status' => true,
                    'message' => 'لم يتم مشاهدة هذا العقار من قبل',
                    'data' => [
                        'property_id' => $propertyId,
                        'view_count' => 0,
                        'first_viewed' => null,
                        'last_viewed' => null,
                        'total_duration' => 0
                    ]
                ]);
            }

            // جلب معلومات العقار
            $property = \App\Models\Property::find($propertyId);

            return response()->json([
                'status' => true,
                'message' => 'تم جلب معلومات المشاهدة بنجاح',
                'data' => [
                    'property_id' => $propertyId,
                    'property_name' => $property->name,
                    'view_count' => $view->view_count,
                    'first_viewed' => $view->created_at,
                    'last_viewed' => $view->viewed_at,
                    'total_duration' => $view->view_duration,
                    'interaction_type' => $view->interaction_type,
                    'days_since_last_view' => now()->diffInDays($view->viewed_at)
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getPropertyViewCount: ' . $e->getMessage());
            
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب معلومات المشاهدة',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي'
            ], 500);
        }
    }

    /**
     * الحصول على العقارات الأكثر مشاهدة للزبون
     */
    public function getMostViewedProperties(Request $request)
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

            $limit = $request->get('limit', 10);
            $mostViewed = $this->propertyViewService->getMostViewedProperties($customer->id, $limit);

            $formattedProperties = $mostViewed->map(function ($view) {
                return [
                    'property_id' => $view->property_id,
                    'view_count' => $view->view_count,
                    'last_viewed' => $view->viewed_at,
                    'property' => [
                        'id' => $view->property->id,
                        'name' => $view->property->name,
                        'location' => $view->property->location,
                        'price' => $view->property->price,
                        'area' => $view->property->area,
                        'image_url' => $view->property->image_url
                    ]
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'تم جلب العقارات الأكثر مشاهدة بنجاح',
                'data' => [
                    'most_viewed_properties' => $formattedProperties,
                    'total_count' => $formattedProperties->count(),
                    'customer_id' => $customer->id
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in PropertyViewController::getMostViewedProperties: ' . $e->getMessage());
            
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب العقارات الأكثر مشاهدة',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي'
            ], 500);
        }
    }

    /**
     * زيادة عداد المشاهدة عند عرض العقار (يتم استدعاؤها عند الدخول على صفحة العقار)
     */
    public function incrementViewCount(Request $request, $id)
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

            // التحقق من وجود العقار
            $property = \App\Models\Property::find($id);
            if (!$property) {
                return response()->json([
                    'status' => false,
                    'message' => 'العقار غير موجود'
                ], 404);
            }

            // تسجيل المشاهدة وزيادة العداد
            $result = $this->propertyViewService->recordPropertyView(
                $customer->id,
                $id,
                $request->get('duration', 60), // مدة افتراضية 60 ثانية
                $request->get('interaction_type', 'view')
            );

            if ($result['success']) {
                // جلب معلومات العقار المحدثة
                $updatedView = \App\Models\PropertyView::where('customer_id', $customer->id)
                    ->where('property_id', $id)
                    ->first();

                return response()->json([
                    'status' => true,
                    'message' => 'تم تحديث عداد المشاهدة بنجاح',
                    'data' => [
                        'property_id' => $id,
                        'property_name' => $property->name,
                        'action' => $result['action'],
                        'old_count' => $result['old_count'] ?? null,
                        'new_count' => $result['new_count'],
                        'total_views_for_property' => $updatedView ? $updatedView->view_count : 0,
                        'timestamp' => now()->toISOString(),
                        'property_info' => [
                            'id' => $property->id,
                            'name' => $property->name,
                            'location' => $property->location,
                            'price' => $property->price,
                            'area' => $property->area,
                            'rooms' => $property->rooms,
                            'floor' => $property->floor,
                            'type' => $property->type,
                            'deal_type' => $property->deal_type,
                            'status' => $property->status,
                            'image_url' => $property->image_url
                        ]
                    ]
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'حدث خطأ أثناء تحديث عداد المشاهدة',
                    'error' => $result['error'] ?? 'خطأ غير معروف'
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Error in incrementViewCount: ' . $e->getMessage());
            
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تحديث عداد المشاهدة',
                'error' => config('app.debug') ? $e->getMessage() : 'خطأ داخلي'
            ], 500);
        }
    }
}
