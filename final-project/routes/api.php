<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AdvertisementController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\RequestController;
use App\Http\Controllers\BaseController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\PropertyRequestController;
use App\Http\Controllers\AcademyController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\CancellationRequestController;
use App\Http\Controllers\Property360ImageController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\ArchivedContractController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\PropertyViewController;
use App\Http\Controllers\PropertyImageController;



Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('/register/customer', [AuthController::class, 'registerCustomer']);
Route::post('/register/admin', [AuthController::class, 'registerAdmin']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/role',[BaseController::class,'getUserFullRole']);

Route::middleware('auth:api')->post('/logout', [AuthController::class, 'logout']);


Route::middleware(['auth:api', 'admin'])->group(function () {
    Route::get('/employees', [EmployeeController::class, 'index']);
    Route::get('/employees/{id}', [EmployeeController::class, 'show']);
    Route::post('/employees',[EmployeeController::class,'registerEmployee']);
    Route::put('/employees/{id}', [EmployeeController::class, 'update']);
    Route::delete('/employees/{id}', [EmployeeController::class, 'destroy']);
});

//Advertisements

Route::get('advertisements', [AdvertisementController::class, 'index']);
Route::middleware(['auth:api', 'role.data_entry'])->group(function () {
    Route::get('advertisements/{id}', [AdvertisementController::class, 'show']); 
    Route::post('advertisements', [AdvertisementController::class, 'store']);
    Route::post('advertisements/{id}', [AdvertisementController::class, 'update']);
    Route::delete('advertisements/{id}', [AdvertisementController::class, 'destroy']);
});
// properties categories
Route::get('categories', [CategoryController::class, 'index']);
Route::get('categories/{id}', [CategoryController::class, 'show']); 
Route::middleware(['auth:api','role.data_entry'])->group(function (){
    Route::post('categories', [CategoryController::class, 'store']);
    Route::post('categories/{id}', [CategoryController::class, 'update']);
    Route::delete('categories/{id}', [CategoryController::class, 'destroy']);
});
//properties
Route::get('/properties/available', [PropertyController::class, 'availableProperties']);
Route::get('/properties/rented', [PropertyController::class, 'rentedProperties']);
Route::get('properties', [PropertyController::class, 'index']);
Route::get('properties/{id}', [PropertyController::class, 'show']);
Route::middleware(['auth:api','role.data_entry'])->group(function (){ 
    Route::post('properties', [PropertyController::class, 'store']);
    Route::post('properties/{id}', [PropertyController::class, 'update']);
    Route::delete('properties/{id}', [PropertyController::class, 'destroy']);
});
//appointments
Route::post('/reserve/{property_id}',[AppointmentController::class,'reserve'])->middleware('customer');
Route::get('/available-appointment/{property_id}',[AppointmentController::class,'availableByProperty']);
 Route::get('/get-reserved/{property_id}',[AppointmentController::class,'reservedByProperty']);
Route::middleware(['auth:api', 'property.viewer'])->prefix('appointments')->group(function () {
    Route::get('/', [AppointmentController::class, 'index']);
    Route::get('/{id}', [AppointmentController::class, 'show']);
    Route::post('/{property_id}', [AppointmentController::class, 'store']); // تعديل هنا
    Route::put('/{property_id}/{id}', [AppointmentController::class, 'update']); // تعديل هنا
    Route::delete('/{id}', [AppointmentController::class, 'destroy']);
   
});

//requests
Route::middleware(['auth:api'])->prefix('requests')->group(function () {

   
    Route::middleware('customer')->group(function () {
        Route::get('/my-requests', [RequestController::class, 'getCustomerRequests']);
        Route::get('/my-request/{id}',[RequestController::class,'getMyRequestById']);
        Route::post('/{property_id}', [RequestController::class, 'store']);
        Route::put('/{property_id}/{id}', [RequestController::class, 'update']);
        Route::delete('/{id}', [RequestController::class, 'destroy']);
        Route::get('/my/property/{propertyId}', [RequestController::class, 'getMyRequestsForProperty']);
        Route::delete('/my/property/{propertyId}', [RequestController::class, 'deleteMyRequestForProperty']);
        Route::get('/my/property/{propertyId}/{id}', [RequestController::class, 'getMySingleRequestWithId']);

    });

    
    Route::middleware('role.data_entry')->group(function () {
        Route::get('/all', [RequestController::class, 'index']); 
        Route::get('/show/{id}', [RequestController::class, 'show']); 
        Route::delete('/delete/{id}', [RequestController::class, 'destroy']); 
        Route::put('/update-status/{property_id}/{id}', [RequestController::class, 'update']);
        Route::get('/properties/{propertyId}', [RequestController::class, 'getRequestsByProperty']);
        Route::get('/properties/{propertyId}/{id}', [RequestController::class, 'getSingleRequestByProperty']); // ✅ طلب واحد لعقار

    });

    Route::middleware('admin')->get('/all/admin',[RequestController::class,'indexA']);

});

  // Evaluation
Route::middleware(['auth:api', 'customer'])->group(function () {
    Route::post('/add/evaluation', [EvaluationController::class, 'store']);
    Route::put('/evaluation/{id}', [EvaluationController::class, 'update']);
    Route::delete('/evaluation/{id}', [EvaluationController::class, 'destroy']);
    Route::get('/fetch/evaluation', [EvaluationController::class, 'fetch']);

});
// all Evaluation
Route::get('/evaluation',[EvaluationController::class,'show']);


// Property Requests 
Route::middleware(['auth:api', 'customer'])->prefix('property-requests')->group(function () {
    Route::post('/add', [PropertyRequestController::class, 'store']);      
    Route::put('/update/{id}', [PropertyRequestController::class, 'update']); 
    Route::delete('/delete-user/{id}', [PropertyRequestController::class, 'destroy']); 
     Route::get('/my-requests', [PropertyRequestController::class, 'getCustomerRequest']);
   
});

// Property Requests 
Route::middleware(['auth:api', 'role.data_entry'])->prefix('property-requests')->group(function () {
    Route::get('/', [PropertyRequestController::class, 'index']);            
    Route::get('/{id}', [PropertyRequestController::class, 'show']);        
    Route::delete('/delete/{id}', [PropertyRequestController::class, 'destroy']);  
     Route::get('/customer/{customerId}', [PropertyRequestController::class, 'getRequestsByCustomer']);
   
});

Route::get('/academy/all', [AcademyController::class, 'show']);

// فقط الزبون يمكنه الإضافة
Route::middleware(['auth:api', 'customer'])->prefix('academy')->group(function () {
    Route::post('/add-customer', [AcademyController::class, 'addAcademy']);
});
//Route::get('/pdfs/download/{filename}', [AcademyController::class, 'downloadPdf'])->name('pdf.download');
Route::get('/academy/pdf/{filename}', [AcademyController::class, 'downloadPdf']);

// فقط موظف إدخال البيانات يمكنه الإضافة والتعديل والحذف
Route::middleware(['auth:api', 'role.data_entry'])->prefix('academy')->group(function () {
    Route::post('/add', [AcademyController::class, 'addAcademy']); // نفس إضافة الزبون
    Route::post('/update/{id}', [AcademyController::class, 'update']);
    Route::delete('/delete/{id}', [AcademyController::class, 'destroy']);
});

Route::middleware(['auth:api', 'customer'])->group(function () {
    Route::post('/add/maintenance/{id}',[MaintenanceController::class,'store']);
    Route::put('/update/maintenance/{id}',[MaintenanceController::class,'update']);
    Route::delete('/delete/maintenance/{id}',[MaintenanceController::class,'destroy']);
    Route::get('/fetch/maintenance', [MaintenanceController::class, 'fetch']);
});
// all Maintenance & update Status
Route::middleware(['auth:api', 'maintenance.manager'])->group(function () {
    Route::get('/maintenance',[MaintenanceController::class,'show']);
    Route::delete('/maintenance/delte/{id}',[MaintenanceController::class,'destroyByManager']);
});
//favorites
Route::middleware('auth:api')->prefix('favorites')->group(function () {
    Route::post('/add/{propertyId}', [FavoriteController::class, 'add']);
    Route::delete('/remove/{propertyId}', [FavoriteController::class, 'remove']);
    Route::get('/', [FavoriteController::class, 'list']);
});

Route::middleware(['auth:api'])->group(function () {

    // صلاحيات موظف إدخال البيانات (يمكن رفع وحذف واستعراض العقود)
    Route::middleware('role.data_entry')->group(function () {
        Route::post('/contracts/upload/{requestId}', [ContractController::class, 'uploadContract']);
        Route::delete('/contracts/{id}', [ContractController::class, 'deleteContract']);
        Route::get('/contracts', [ContractController::class, 'index']);
        Route::get('/contracts/all-active', [ContractController::class, 'allActiveContracts']);
        Route::get('/contracts/all-finished', [ContractController::class, 'allFinishedContracts']);
    });

    // صلاحيات الزبون (يمكن تحديث حالة العقد: الموافقة أو الرفض + تقديم شكوى)
    Route::middleware('customer')->group(function () {
        Route::put('/contracts/status/{id}', [ContractController::class, 'updateStatus']);
        Route::get('/contracts/my-active', [ContractController::class, 'myActiveContracts']);
        Route::get('/contracts/my-finished', [ContractController::class, 'myFinishedContracts']);
       // Route::post('/cancel-request/{contractId}', [CancellationRequestController::class, 'store']);

    });
    Route::middleware('admin')->group(function () {
        //Route::get('/cancellation-requests/pending', [CancellationRequestController::class, 'pending']);
       // Route::put('/cancellation-requests/{id}/decision', [CancellationRequestController::class, 'decision']);
        Route::get('/contracts/admin/all-active', [ContractController::class, 'allActiveContracts']);
        Route::get('/contracts/admin/all-finished', [ContractController::class, 'allFinishedContracts']);
    });

});

Route::middleware(['auth:api', 'customer'])->group(function () {
    Route::post('/contracts/cancel/{contractId}', [CancellationRequestController::class, 'store']);
    // باقي راوتات الزبون...
});
Route::middleware(['auth:api', 'admin'])->group(function () {
        Route::get('/cancellation-requests/pending', [CancellationRequestController::class, 'pending']);
        Route::put('/cancellation-requests/{id}/decision', [CancellationRequestController::class, 'decision']);
       
    });

    Route::middleware('auth:api')->group(function () {
    Route::get('/contracts/by-request/{requestId}', [ContractController::class, 'showByRequestId']);
});

//get complaiments
Route::middleware(['auth:api', 'admin'])->group(function () {
    Route::get('/contracts/with-complaints', [ContractController::class, 'getContractsWithComplaints']);
});

//fcm
Route::post('/save-device-token', function (Request $request) {
    $request->validate([
        'device_token' => 'required|string',
    ]);

    auth()->user()->deviceTokens()->updateOrCreate([
        'device_token' => $request->device_token
    ]);

    return response()->json(['message' => 'Device token saved']);
})->middleware('auth:api');

Route::get('/test-notification', function (\App\Services\FirebaseService $firebase) {
    $user = \App\Models\User::find(11); // غيّر الرقم حسب المستخدم الموجود عندك
    $token = $user->deviceTokens()->latest()->first()->device_token ?? null;

    if (!$token) {
        return response()->json(['message' => 'لا يوجد توكن لهذا المستخدم']);
    }

    $firebase->sendNotification($token, '🎉 اختبار ناجح', 'الإشعار يعمل الآن');

    return response()->json(['message' => 'تم إرسال الإشعار']);
});

Route::middleware('auth:api')->post('/save-token', [BaseController::class, 'storeDeviceToken']);

//images
Route::middleware('role.data_entry')->prefix('properties/{property}/images360')->group(function () {
    Route::post('/', [Property360ImageController::class, 'upload']);
});

Route::middleware('role.data_entry')->delete('/images360/{id}', [Property360ImageController::class, 'delete']);
Route::get('/properties/{property}/images360', [Property360ImageController::class, 'list']);
//complaints
Route::middleware(['auth:api', 'admin'])->group(function () {
    Route::get('/contracts/{id}/complaint', [ContractController::class, 'getComplaintForContract']);
});
//offers
Route::prefix('offers')->middleware(['auth:api'])->group(function () {
    
   
    Route::middleware('role.data_entry')->group(function () {
        Route::post('/offers/{property_id}', [OfferController::class, 'store']);         
        Route::put('update/{id}', [OfferController::class, 'update']);      
        Route::delete('/delete/{id}', [OfferController::class, 'destroy']); 
    });
            
});

Route::get('/offers', [OfferController::class, 'index']);  
//عرض العقارات المستأجرة من قبل الزبون 
Route::middleware(['auth:api', 'customer'])->group(function () {
    Route::get('/maintenance/rented-properties', [MaintenanceController::class, 'getRentedProperties']);
});
//العقود المؤرشفة 
Route::prefix('archived-contracts')->middleware(['auth:api'])->group(function () {

    Route::middleware('admin')->group(function () {
        Route::get('/', [ArchivedContractController::class, 'index']);
        Route::get('/contract/{contractId}', [ArchivedContractController::class, 'showByContractId']);
        Route::get('/admin/Active/contract', [ArchivedContractController::class, 'allActiveArchivedContracts']);
        Route::get('/admin/finished/contract', [ArchivedContractController::class, 'allFinishedArchivedContracts']);

    });

    Route::middleware('role.data_entry')->group(function () {
        Route::get('/', [ArchivedContractController::class, 'index']);
        Route::post('/{contract_id}', [ArchivedContractController::class, 'store']);
        Route::get('/contract/{contractId}', [ArchivedContractController::class, 'showByContractId']);
        Route::get('/Active/contract', [ArchivedContractController::class, 'allActiveArchivedContracts']);
        Route::get('/finished/contract', [ArchivedContractController::class, 'allFinishedArchivedContracts']);


    });

    Route::middleware('customer')->group(function () {
       Route::get('customer/Active/contract', [ArchivedContractController::class, 'myActiveArchivedContracts']);
        Route::get('customer/finished/contract', [ArchivedContractController::class, 'myFinishedArchivedContracts']);
        Route::post('customer/{contract_id}', [ArchivedContractController::class, 'store']);
       

    });

});

// ==================== الاقتراحات الذكية ====================
Route::middleware(['auth:api', 'customer'])->prefix('recommendations')->group(function () {
    // الحصول على اقتراحات مخصصة
    Route::get('/personalized', [RecommendationController::class, 'getPersonalizedRecommendations']);
    
    // تفعيل/إلغاء تفعيل الاقتراحات الذكية
    Route::post('/toggle', [RecommendationController::class, 'toggleSmartRecommendations']);
    
    // إحصائيات الاقتراحات
    Route::get('/stats', [RecommendationController::class, 'getRecommendationStats']);
    
    // اختبار حساب النقاط (للتصحيح فقط)
    Route::get('/debug-scoring', [RecommendationController::class, 'debugScoring']);
});

// ==================== إدارة مشاهدات العقارات ====================
Route::middleware(['auth:api', 'customer'])->prefix('property-views')->group(function () {
    // تسجيل مشاهدة عقار
    Route::post('/record', [PropertyViewController::class, 'recordView']);
    
    // الحصول على إحصائيات المشاهدات
    Route::get('/stats', [PropertyViewController::class, 'getViewStats']);
    
    // الحصول على العقارات الأكثر مشاهدة
    Route::get('/most-viewed', [PropertyViewController::class, 'getMostViewedProperties']);
    
    // معرفة عدد مرات مشاهدة عقار معين
    Route::get('/property/{property_id}/count', [PropertyViewController::class, 'getPropertyViewCount']);
});

// ==================== زيادة عداد المشاهدة عند عرض العقار ====================
Route::middleware(['auth:api', 'customer'])->prefix('properties')->group(function () {
    // زيادة عداد المشاهدة عند عرض العقار
    Route::get('/{id}/view', [PropertyViewController::class, 'incrementViewCount']);
});

//===================صور العقار =========================
Route::middleware(['auth:api', 'role.data_entry'])->prefix('properties/{propertyId}/images')->group(function () {
    Route::get('/', [PropertyImageController::class, 'index']);     // استعراض صور العقار
    Route::post('/', [PropertyImageController::class, 'store']);    // إضافة صورة
    Route::delete('{imageId}', [PropertyImageController::class, 'destroy']); // حذف صورة
});
