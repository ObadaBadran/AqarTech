<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\PropertyService;
use Illuminate\Support\Facades\Validator;
use App\Models\PropertyView;
use Illuminate\Support\Facades\Auth;


class PropertyController extends Controller
{
    protected $propertyService;

    public function __construct(PropertyService $propertyService)
    {
        $this->propertyService = $propertyService;
    }

    // عرض كل العقارات
    public function index()
    {
        $properties = $this->propertyService->getAllProperties();
        return response()->json($properties);
    }


    // عرض العقارات المتاحة
     public function availableProperties()
      {
        $properties = $this->propertyService->getPropertiesByStatus('available');
        return response()->json($properties);
      }

   // عرض العقارات المستأجرة
  public function rentedProperties()
   {
    $properties = $this->propertyService->getPropertiesByStatus('rented');
    return response()->json($properties);
   }
      
   
    // عرض عقار محدد
    public function show($id)
    {
        $property = $this->propertyService->getPropertyById($id);

        if (!$property) {
            return response()->json(['message' => 'العقار غير موجود'], 404);
        }

        // تسجيل المشاهدة وإنشاء/تحديث العداد إن وُجد زبون
        $user = Auth::user();
        $customer = $user?->customer;

        if ($customer) {
            // استخدام PropertyViewService لتسجيل المشاهدة
            $propertyViewService = app(\App\Services\PropertyViewService::class);
            $viewResult = $propertyViewService->recordPropertyView(
                $customer->id, 
                $id, 
                60, // مدة افتراضية للمشاهدة
                'view'
            );

            // إضافة معلومات المشاهدة للاستجابة
            $propertyArray = $property->toArray();
            $propertyArray['view_tracking'] = [
                'action' => $viewResult['action'],
                'old_count' => $viewResult['old_count'] ?? null,
                'new_count' => $viewResult['new_count'],
                'message' => $viewResult['message']
            ];
        } else {
            $propertyArray = $property->toArray();
            $propertyArray['view_tracking'] = null;
        }

        // إجمالي عدد المشاهدات للعقار
        $totalViews = PropertyView::where('property_id', $id)->sum('view_count');
        $propertyArray['total_property_views'] = $totalViews;

        return response()->json($propertyArray);
    }

    // إضافة عقار جديد
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'            => 'required|string|max:255',
            'location'        => 'required|string|max:255',
            'area'            => 'required|numeric',
            'rooms'           => 'required|integer|min:1',
            'floor'           => 'nullable|integer',
            'price'           => 'required|numeric',
            'type'            => 'required|string|max:100',
            'deal_type'       => 'required|string|max:50',
            'status'          => 'required|in:available,rented',
            'image'           => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'description'     => 'nullable|string|max:1000',
            'ownership_pdf'   => 'nullable|mimes:pdf|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $property = $this->propertyService->createProperty($request->all());
        return response()->json(['message' => 'Property created successfully', 'property' => $property], 201);
    }

    // تعديل بيانات عقار
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name'            => 'required|string|max:255',
            'location'        => 'sometimes|string|max:255',
            'area'            => 'sometimes|numeric',
            'rooms'           => 'sometimes|integer|min:1',
            'floor'           => 'nullable|integer',
            'price'           => 'sometimes|numeric',
            'type'            => 'sometimes|string|max:100',
           'deal_type'       => 'required|string|max:50',
            'status'          => 'sometimes|in:available,rented',
            'image'           => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'description'     => 'nullable|string|max:1000',
            'ownership_pdf'   => 'nullable|mimes:pdf|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $property = $this->propertyService->updateProperty($id, $request->all());
        return response()->json(['message' => 'Property updated successfully', 'property' => $property]);
    }

    // حذف عقار
    public function destroy($id)
    {
        $this->propertyService->deleteProperty($id);
        return response()->json(['message' => 'Property deleted successfully']);
    }
}
