<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class FcmService
{
    private $projectId;
    private $credentials;

    public function __construct()
    {
        $this->credentials = json_decode(file_get_contents(config('services.firebase.credentials_file')), true);
        $this->projectId = $this->credentials['project_id'];
    }

    private function getAccessToken()
    {
        return Cache::remember('fcm_access_token', 55 * 60, function () {
            try {
                $now = time();
                $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
                $payload = json_encode([
                    'iss' => $this->credentials['client_email'],
                    'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                    'aud' => $this->credentials['token_uri'],
                    'exp' => $now + 3600,
                    'iat' => $now,
                ]);

                $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
                $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));

                $signatureInput = $base64UrlHeader . "." . $base64UrlPayload;

                $privateKey = $this->credentials['private_key'];
                // Fix newline if escaped
                if (strpos($privateKey, '\n') !== false) {
                    $privateKey = str_replace('\n', "\n", $privateKey);
                }

                $success = openssl_sign($signatureInput, $signature, $privateKey, 'SHA256');

                if (!$success) {
                    Log::error('FCM: OpenSSL verify failed: ' . openssl_error_string());
                    return null;
                }

                $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
                $jwt = $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;

                $response = Http::asForm()->post($this->credentials['token_uri'], [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

                if ($response->successful()) {
                    return $response->json()['access_token'];
                }

                Log::error('FCM: Failed to exchange JWT', ['response' => $response->body()]);
                return null;
            } catch (\Exception $e) {
                Log::error('FCM: Token error: ' . $e->getMessage());
                return null;
            }
        });
    }

    public function sendToToken(string $token, string $title, string $body, array $data = []): bool
    {
        $payload = [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => $data,
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'sound' => 'default',
                        'channel_id' => 'absensi_channel',
                    ],
                ]
            ],
        ];

        return $this->send($payload);
    }

    public function sendToTopic(string $topic, string $title, string $body, array $data = []): bool
    {
        $payload = [
            'message' => [
                'topic' => $topic,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => $data,
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'sound' => 'default',
                        'channel_id' => 'absensi_channel',
                    ],
                ]
            ],
        ];

        return $this->send($payload);
    }

    public function sendToStudent(Student $student, string $title, string $body, array $data = []): bool
    {
        if (empty($student->fcm_token)) {
            return false;
        }
        return $this->sendToToken($student->fcm_token, $title, $body, $data);
    }

    private function send(array $payload): bool
    {
        $accessToken = $this->getAccessToken();

        if (!$accessToken) {
            return false;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ])->post("https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send", $payload);

            if ($response->successful()) {
                Log::info('FCM notification sent', ['response' => $response->json()]);
                return true;
            }

            Log::error('FCM notification failed', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error('FCM notification error: ' . $e->getMessage());
            return false;
        }
    }
}
