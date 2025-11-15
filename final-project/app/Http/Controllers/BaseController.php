<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\DeviceToken;

class BaseController extends Controller
{

    public function storeDeviceToken(Request $request)
{
    $request->validate([
        'device_token' => 'required|string|unique:device_tokens,device_token',
    ]);

    $user = auth()->user();

    if (!$user) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    // احفظ أو حدث التوكن للمستخدم
    \App\Models\DeviceToken::updateOrCreate(
        [
            'user_id' => $user->id,
            'device_token' => $request->device_token,
        ],
        ['device_token' => $request->device_token]
    );

    return response()->json(['message' => 'Device token saved successfully']);
}

    public function getUserFullRole(Request $request)
{
    $user = Auth::user();

    if (!$user) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }

    $baseRole = $user->role;

    // تحقق من إذا كان المستخدم موظف ونضيف الدور الداخلي
    if ($baseRole === 'employee' && $user->employee) {
        $detailedRole = $user->employee->role;
        return response()->json([
            'role' => "employee ({$detailedRole})"
        ]);
    }

    // admin أو customer
    return response()->json([
        'role' => $baseRole
    ]);
}
}
