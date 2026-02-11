<?php

namespace Modules\Notify\PushProviders;

use Modules\Notify\Contracts\PushProvider;
use Modules\Notify\Contracts\PushPayload;
use Modules\Notify\Contracts\PushResult;
use Illuminate\Support\Facades\Http;

class FcmProvider implements PushProvider
{
    private string $serverKey;
    private string $projectId;
    
    public function __construct()
    {
        $config = config('notify.push.fcm');
        $this->serverKey = $config['server_key'] ?? '';
        $this->projectId = $config['project_id'] ?? '';
    }
    
    public function getName(): string
    {
        return 'fcm';
    }
    
    public function send(string $token, PushPayload $payload): PushResult
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $this->serverKey,
                'Content-Type' => 'application/json',
            ])->post('https://fcm.googleapis.com/fcm/send', [
                'to' => $token,
                'notification' => [
                    'title' => $payload->title,
                    'body' => $payload->body,
                    'sound' => $payload->sound,
                    'badge' => $payload->badge,
                    'image' => $payload->image,
                    'click_action' => $payload->clickAction,
                ],
                'data' => $payload->data,
                'priority' => $payload->priority,
                'time_to_live' => $payload->ttl,
            ]);
            
            if ($response->successful()) {
                $result = $response->json();
                
                if (isset($result['success']) && $result['success'] > 0) {
                    return PushResult::success($result['results'][0]['message_id'] ?? 'unknown');
                }
                
                // 处理错误
                $error = $result['results'][0]['error'] ?? 'Unknown error';
                $errorCode = $this->mapFcmError($error);
                
                return PushResult::failure($error, $errorCode);
            }
            
            return PushResult::failure('HTTP error: ' . $response->status());
        } catch (\Exception $e) {
            return PushResult::failure($e->getMessage());
        }
    }
    
    public function sendBatch(array $tokens, PushPayload $payload): array
    {
        $results = [];
        
        // FCM 支持批量发送，最多 1000 个 token
        $chunks = array_chunk($tokens, 1000);
        
        foreach ($chunks as $chunk) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => 'key=' . $this->serverKey,
                    'Content-Type' => 'application/json',
                ])->post('https://fcm.googleapis.com/fcm/send', [
                    'registration_ids' => $chunk,
                    'notification' => [
                        'title' => $payload->title,
                        'body' => $payload->body,
                        'sound' => $payload->sound,
                        'badge' => $payload->badge,
                        'image' => $payload->image,
                        'click_action' => $payload->clickAction,
                    ],
                    'data' => $payload->data,
                    'priority' => $payload->priority,
                    'time_to_live' => $payload->ttl,
                ]);
                
                if ($response->successful()) {
                    $result = $response->json();
                    
                    foreach ($result['results'] as $index => $item) {
                        if (isset($item['message_id'])) {
                            $results[] = PushResult::success($item['message_id']);
                        } else {
                            $error = $item['error'] ?? 'Unknown error';
                            $errorCode = $this->mapFcmError($error);
                            $results[] = PushResult::failure($error, $errorCode);
                        }
                    }
                } else {
                    foreach ($chunk as $token) {
                        $results[] = PushResult::failure('HTTP error: ' . $response->status());
                    }
                }
            } catch (\Exception $e) {
                foreach ($chunk as $token) {
                    $results[] = PushResult::failure($e->getMessage());
                }
            }
        }
        
        return $results;
    }
    
    public function validateToken(string $token): bool
    {
        // FCM token 通常是 152 个字符
        return strlen($token) > 100 && strlen($token) < 200;
    }
    
    /**
     * 映射 FCM 错误代码
     */
    private function mapFcmError(string $error): string
    {
        return match($error) {
            'InvalidRegistration', 'NotRegistered' => 'INVALID_TOKEN',
            'MismatchSenderId' => 'INVALID_SENDER',
            'MessageTooBig' => 'MESSAGE_TOO_BIG',
            'InvalidDataKey' => 'INVALID_DATA',
            'InvalidTtl' => 'INVALID_TTL',
            'Unavailable' => 'SERVICE_UNAVAILABLE',
            'InternalServerError' => 'INTERNAL_ERROR',
            default => 'UNKNOWN_ERROR',
        };
    }
}
