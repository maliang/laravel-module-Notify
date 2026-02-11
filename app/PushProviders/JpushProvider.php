<?php

namespace Modules\Notify\PushProviders;

use Modules\Notify\Contracts\PushProvider;
use Modules\Notify\Contracts\PushPayload;
use Modules\Notify\Contracts\PushResult;
use Illuminate\Support\Facades\Http;

class JpushProvider implements PushProvider
{
    private string $appKey;
    private string $masterSecret;
    
    public function __construct()
    {
        $config = config('notify.push.jpush');
        $this->appKey = $config['app_key'] ?? '';
        $this->masterSecret = $config['master_secret'] ?? '';
    }
    
    public function getName(): string
    {
        return 'jpush';
    }
    
    public function send(string $token, PushPayload $payload): PushResult
    {
        try {
            $response = Http::withBasicAuth($this->appKey, $this->masterSecret)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post('https://api.jpush.cn/v3/push', [
                    'platform' => 'all',
                    'audience' => [
                        'registration_id' => [$token],
                    ],
                    'notification' => [
                        'alert' => $payload->body,
                        'android' => [
                            'alert' => $payload->body,
                            'title' => $payload->title,
                            'extras' => $payload->data,
                        ],
                        'ios' => [
                            'alert' => $payload->body,
                            'sound' => $payload->sound,
                            'badge' => $payload->badge ?? '+1',
                            'extras' => $payload->data,
                        ],
                    ],
                    'options' => [
                        'time_to_live' => $payload->ttl,
                        'apns_production' => !config('notify.push.jpush.sandbox', false),
                    ],
                ]);
            
            if ($response->successful()) {
                $result = $response->json();
                $messageId = $result['msg_id'] ?? 'unknown';
                return PushResult::success($messageId);
            }
            
            // 处理错误
            $error = $response->json();
            $errorMessage = $error['error']['message'] ?? 'Unknown error';
            $errorCode = $this->mapJpushError($error['error']['code'] ?? 0);
            
            return PushResult::failure($errorMessage, $errorCode);
        } catch (\Exception $e) {
            return PushResult::failure($e->getMessage());
        }
    }
    
    public function sendBatch(array $tokens, PushPayload $payload): array
    {
        // 极光推送支持批量发送，最多 1000 个 registration_id
        $chunks = array_chunk($tokens, 1000);
        $results = [];
        
        foreach ($chunks as $chunk) {
            try {
                $response = Http::withBasicAuth($this->appKey, $this->masterSecret)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post('https://api.jpush.cn/v3/push', [
                        'platform' => 'all',
                        'audience' => [
                            'registration_id' => $chunk,
                        ],
                        'notification' => [
                            'alert' => $payload->body,
                            'android' => [
                                'alert' => $payload->body,
                                'title' => $payload->title,
                                'extras' => $payload->data,
                            ],
                            'ios' => [
                                'alert' => $payload->body,
                                'sound' => $payload->sound,
                                'badge' => $payload->badge ?? '+1',
                                'extras' => $payload->data,
                            ],
                        ],
                        'options' => [
                            'time_to_live' => $payload->ttl,
                            'apns_production' => !config('notify.push.jpush.sandbox', false),
                        ],
                    ]);
                
                if ($response->successful()) {
                    $result = $response->json();
                    $messageId = $result['msg_id'] ?? 'unknown';
                    
                    // 批量发送成功，为每个 token 创建成功结果
                    foreach ($chunk as $token) {
                        $results[] = PushResult::success($messageId);
                    }
                } else {
                    $error = $response->json();
                    $errorMessage = $error['error']['message'] ?? 'Unknown error';
                    $errorCode = $this->mapJpushError($error['error']['code'] ?? 0);
                    
                    // 批量发送失败，为每个 token 创建失败结果
                    foreach ($chunk as $token) {
                        $results[] = PushResult::failure($errorMessage, $errorCode);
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
        // 极光推送的 registration_id 通常是 18-20 位字符
        return strlen($token) >= 18 && strlen($token) <= 30;
    }
    
    /**
     * 映射极光推送错误代码
     */
    private function mapJpushError(int $code): string
    {
        return match($code) {
            1011 => 'INVALID_TOKEN',
            1020 => 'INVALID_AUDIENCE',
            1030 => 'MESSAGE_TOO_BIG',
            2002 => 'INVALID_API_KEY',
            2003 => 'AUTHENTICATION_FAILED',
            2004 => 'INVALID_PARAMETER',
            2005 => 'MISSING_PARAMETER',
            2008 => 'RATE_LIMIT_EXCEEDED',
            2009 => 'INSUFFICIENT_BALANCE',
            3001 => 'SERVICE_UNAVAILABLE',
            3002 => 'INTERNAL_ERROR',
            default => 'UNKNOWN_ERROR',
        };
    }
}
