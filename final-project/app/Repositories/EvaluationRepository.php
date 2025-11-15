<?php


namespace App\Repositories;


use App\Models\Evaluation;
use App\Models\Customer;
use Illuminate\Support\Facades\Auth;

class EvaluationRepository
{

    public function getById($id)
    {
        return Evaluation::findOrFail($id);
    }

    public function isOwner(Evaluation $evaluation)
    {
        return $evaluation->customer_id === auth()->user()->customer->id ;
    }

   public function addEvaluation(array $data)
{
    // البحث عن العميل المرتبط بالمستخدم الحالي
    $customer = Customer::where('user_id', auth()->id())->first();

    if (!$customer) {
        // إذا لم يُعثر على عميل مرتبط بالمستخدم، يمكن رمي استثناء أو إرجاع null
        throw new \Exception('Customer not found for the authenticated user.');
    }

    return Evaluation::create([
        'customer_id' => $customer->id,
        'credibility_rating' => $data['credibility_rating'],
        'service_quality_rating' => $data['service_quality_rating'],

        'recommendation' => $data['recommendation'] ?? null,
    ]);
}

    public function update(Evaluation $evaluation, array $data)
    {
        return $evaluation->update($data);
    }

    public function delete(Evaluation $evaluation)
    {
        return $evaluation->delete();
    }

    public function getAll()
    {
        return Evaluation::all();
    }

    public function fetch()
    {
        $id = auth()->user()->customer->id;
        $evaluation = Evaluation::where('customer_id', $id)->get();

        return $evaluation;
    }
    /*public function average($id)
    {
       
        $average = Evaluation::where('property_id', $id)->avg('rating');
        return $average;
    }*/
}
