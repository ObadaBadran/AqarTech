<?php

namespace App\Services;
use App\Models\DeviceToken;
use Illuminate\Http\Request;
use App\Repositories\AuthRepository;
use Illuminate\Support\Facades\Auth;

class AuthService
{
    protected $authRepo;

    public function __construct(AuthRepository $authRepo)
    {
        $this->authRepo = $authRepo;
    }

    public function registerCustomer(array $data)
    {
        return $this->authRepo->registerCustomer($data);
    }

    public function registerAdmin(array $data)
    {
        return $this->authRepo->registerAdmin($data);
    }

  public function login(Request $request)
   {
    $request->validate([
        'email' => 'required|email',
        'password' => 'required|string',
        'fcm_token' => 'required|string',
    ]);

    $credentials = $request->only(['email', 'password']);

    if (!$token = auth()->attempt($credentials)) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }

    $user = auth()->user();

    DeviceToken::updateOrCreate(
        ['device_token' => $request->fcm_token],
        ['user_id' => $user->id]
    );

    return response()->json([
        'access_token' => $token,
        'token_type'   => 'bearer',
        'expires_in'   => auth()->factory()->getTTL() * 60
    ]);
}

    public function logout()
    {
        auth()->logout();
    }
}
