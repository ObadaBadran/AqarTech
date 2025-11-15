<?php

namespace App\Services;

use App\Repositories\CancellationRequestRepository;
use App\Repositories\ContractRepository;
use App\Services\FirebaseService;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class CancellationRequestService
{
    protected $repo;
    protected $contractRepo;
    protected $firebase;

    public function __construct(
        CancellationRequestRepository $repo, 
        ContractRepository $contractRepo,
        FirebaseService $firebase
    ) {
        $this->repo = $repo;
        $this->contractRepo = $contractRepo;
        $this->firebase = $firebase;
    }

   public function requestCancellation($customerId, $contractId, $reason = null)
   {
    $contract = $this->contractRepo->find($contractId);

    if (!$contract) {
        throw new ModelNotFoundException("العقد غير موجود");
    }

    if (!$contract->archivedContract) {
        throw new \Exception("لا يمكن تقديم طلب إلغاء قبل توقيع وأرشفة العقد");
    }

    // تحقق من نوع الطلب المرتبط بالعقد
    if ($contract->request->request_type !== 'rent') {
        throw new ModelNotFoundException("عقد غير صالح للإلغاء لأنه ليس من نوع rent");
    }

    if ($contract->request->customer_id !== $customerId) {
        abort(403, "لا تملك صلاحية هذا العقد");
    }

    $cancellationRequest = $this->repo->create([
        'contract_id' => $contractId,
        'customer_id' => $customerId,
        'reason' => $reason,
        'status' => 'pending',
    ]);

    $this->sendCancellationRequestNotification($cancellationRequest);

    return $cancellationRequest;
    }

    /**
     * إرسال إشعار للمدير العام عند طلب إلغاء العقد
     */
    private function sendCancellationRequestNotification($cancellationRequest)
    {
        try {
            // جلب معلومات العقد والزبون والعقار
            $contract = $cancellationRequest->contract;
            $customer = $cancellationRequest->customer;
            $property = $contract->request->property;
            
            $customerName = $customer->user->name ?? 'زبون';
            $propertyName = $property->name ?? 'عقار';
            $reason = $cancellationRequest->reason ? " - السبب: {$cancellationRequest->reason}" : '';

            // جلب جميع المدراء العامين (users مع role admin)
            $admins = \App\Models\User::where('role', 'admin')
                ->with('deviceTokens')
                ->get();

            if ($admins->isEmpty()) {
                \Log::warning('No admins found to send cancellation request notification');
                return;
            }

            $title = 'طلب إلغاء عقد جديد';
            $body = "الزبون {$customerName} يطلب إلغاء العقد للعقار: {$propertyName}{$reason}";

            // إرسال الإشعار لجميع المدراء العامين
            foreach ($admins as $admin) {
                if ($admin->deviceTokens->isNotEmpty()) {
                    foreach ($admin->deviceTokens as $token) {
                        \Log::info("Sending cancellation request notification to admin: {$admin->name}");
                        
                        $result = $this->firebase->sendNotification(
                            $token->device_token,
                            $title,
                            $body
                        );
                        
                        \Log::info("Firebase response for admin: " . json_encode($result));
                    }
                }
            }

            \Log::info("Cancellation request notification sent successfully to {$admins->count()} admins");

        } catch (\Exception $e) {
            \Log::error("Error sending cancellation request notification: " . $e->getMessage());
        }
    }

    public function handleDecision($id, $decision)
   {
    $request = $this->repo->find($id);

    if (!$request->contract) {
        return response()->json(['message' => 'العقد المرتبط غير موجود أو تم حذفه'], 404);
    }

    
    $updatedRequest = $this->repo->update($id, ['status' => $decision]);

    if ($decision === 'approved') {
        \Log::info("Deleting contract id: {$request->contract->id} because decision is approved.");
        $request->contract->delete();

       
        $updatedRequest->setRelation('contract', null);
    } else {
        \Log::info("No deletion performed. Decision: {$decision}");
        // إرسال إشعار للزبون عند رفض طلب الإلغاء
        $this->sendCancellationRejectionNotification($updatedRequest);
    }

    return $updatedRequest;
   }

    /**
     * إرسال إشعار للزبون عند رفض طلب الإلغاء
     */
    private function sendCancellationRejectionNotification($cancellationRequest)
    {
        try {
            // جلب معلومات العقد والزبون والعقار
            $contract = $cancellationRequest->contract;
            $customer = $cancellationRequest->customer;
            $property = $contract->request->property;
            
            $customerName = $customer->user->name ?? 'زبون';
            $propertyName = $property->name ?? 'عقار';

            $title = 'تم رفض طلب إلغاء العقد';
            $body = "عذراً {$customerName}، تم رفض طلب إلغاء العقد للعقار: {$propertyName}";

            // التحقق من وجود توكنات أجهزة للزبون
            if ($customer->user->deviceTokens->isEmpty()) {
                \Log::warning('Customer has no device tokens: ' . $customerName);
                return;
            }

            // إرسال الإشعار لجميع أجهزة الزبون
            foreach ($customer->user->deviceTokens as $token) {
                \Log::info("Sending cancellation rejection notification to customer: {$customerName}");
                
                $result = $this->firebase->sendNotification(
                    $token->device_token,
                    $title,
                    $body
                );
                
                \Log::info("Firebase response for customer: " . json_encode($result));
            }

            \Log::info("Cancellation rejection notification sent successfully to customer: {$customerName}");

        } catch (\Exception $e) {
            \Log::error("Error sending cancellation rejection notification: " . $e->getMessage());
        }
    }

    public function getPending()
    {
        return $this->repo->getPendingRequests();
    }
}
