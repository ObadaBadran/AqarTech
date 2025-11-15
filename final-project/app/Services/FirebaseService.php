<?php

namespace App\Services;

use Google\Client as GoogleClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class FirebaseService
{
    protected $apiUrl = 'https://fcm.googleapis.com/v1/projects/final-project-for-rama/messages:send';

    protected $accessToken;

    public function __construct()
    {
        $this->accessToken = $this->getAccessToken();
    }

    protected function getAccessToken()
    {
        $credentialsPath = base_path(env('FCM_CREDENTIALS_PATH'));

        $client = new GoogleClient();
        $client->setAuthConfig($credentialsPath);
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');

        return $client->fetchAccessTokenWithAssertion()['access_token'];
    }

public function sendNotification($deviceToken, $title, $body, ?array $data = null)
{
    $payload = [
        'message' => [
            'token' => $deviceToken,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
        ]
    ];

    
    if (!empty($data)) {
        $payload['message']['data'] = $data;
    }

    $response = Http::withToken($this->accessToken)
        ->post($this->apiUrl, $payload);

    if ($response->failed()) {
        \Log::error('Firebase Error: ', $response->json());
    }

    return $response->json();
}
}
