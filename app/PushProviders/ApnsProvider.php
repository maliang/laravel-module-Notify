<?php

namespace Modules\Notify\PushProviders;

use Modules\Notify\Contracts\PushProvider;
use Modules\Notify\Contracts\PushPayload;
use Modules\Notify\Contracts\PushResult;
use Illuminate\Support\Facades\Http;

class ApnsProvider implements PushProvider
{
    private string $teamId;
    private string $keyId;
    private string $privateKey;
    private string $bundleId;
    private bool $sandbox;
    private ?string $jwtToken = null;
    private ?int $jwtExpiry = null;
    
    public function __construct()
    {
        $config = config('notify.push.apns');
        $this->teamId = $config['team_id'] ?? '';
        $this->keyId = $config['key_id'] ?? '';
        $this->privateKey = $config['private_key'] ?? '';
        $this->bundleId = $config['bundle_id'] ?? '';
        $this->sandbox = $config['sandbox'] ?? false;
    }
    
    public function getName(): string
    {
        return 'apns';
    }
    
    public function send(string $token, PushPayload $payload): PushResult
    {
        try {
            $url = $this->getApnsUrl($token);
            $jwt = $this->generateJwt();
            
            $response = Http::withHeaders([
                'authorization' => 'bearer ' . $jwt,
                'apns-topic' => $this->bundleId,
                'apns-priority' => $payload->priority === 'high' ? '10' : '5',
                'apns-expiration' => time() + $payload->ttl,
            ])->post($url, [
                'aps' => [
                    'alert' => [
                        'title' => $payload->title,
                        'body' => $payload->body,
                    ],
                    'sound' => $payload->sound,
                    'badge' => $payload->badge,
                ],
                'data' => $payload->data,
            ]);
            
            if ($response->successful()) {
                $apnsId = $response->header('apns-id');
                return PushResult::success($apnsId ?? 'unknown');
            }
            
            // 处理错误
            $error = $response->json();
            $reason = $error['reason'] ?? 'Unknown error';
            $errorCode = $this->mapApnsError($reason);
            
            return PushResult::failure($reason, $errorCode);
        } catch (\Exception $e) {
            return PushResult::failure($e->getMessage());
        }
    }
    
    public function sendBatch(array $tokens, PushPayload $payload): array
    {
        $results = [];
        
        // APNs 不支持批量发送，需要逐个发送
        foreach ($tokens as $token) {
            $results[] = $this->send($token, $payload);
        }
        
        return $results;
    }
    
    public function validateToken(string $token): bool
    {
        // APNs device token 是 64 个十六进制字符
        return strlen($token) === 64 && ctype_xdigit($token);
    }
    
    /**
     * 获取 APNs URL
     */
    private function getApnsUrl(string $token): string
    {
        $host = $this->sandbox 
            ? 'https://api.sandbox.push.apple.com'
            : 'https://api.push.apple.com';
        
        return "{$host}/3/device/{$token}";
    }
    
    /**
     * 生成 JWT token
     */
    private function generateJwt(): string
    {
        // 如果 token 还有效，直接返回
        if ($this->jwtToken && $this->jwtExpiry && time() < $this->jwtExpiry) {
            return $this->jwtToken;
        }
        
        $header = [
            'alg' => 'ES256',
            'kid' => $this->keyId,
        ];
        
        $payload = [
            'iss' => $this->teamId,
            'iat' => time(),
        ];
        
        $headerEncoded = $this->base64UrlEncode(json_encode($header));
        $payloadEncoded = $this->base64UrlEncode(json_encode($payload));
        
        $signature = '';
        $dataToSign = "{$headerEncoded}.{$payloadEncoded}";
        
        // 使用私钥签名
        $privateKey = openssl_pkey_get_private($this->privateKey);
        if ($privateKey === false) {
            throw new \RuntimeException('Invalid APNs private key');
        }
        
        openssl_sign($dataToSign, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        $signatureEncoded = $this->base64UrlEncode($signature);
        
        $this->jwtToken = "{$headerEncoded}.{$payloadEncoded}.{$signatureEncoded}";
        $this->jwtExpiry = time() + 3000; // JWT 有效期 50 分钟
        
        return $this->jwtToken;
    }
    
    /**
     * Base64 URL 编码
     */
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    /**
     * 映射 APNs 错误代码
     */
    private function mapApnsError(string $reason): string
    {
        return match($reason) {
            'BadDeviceToken', 'Unregistered' => 'INVALID_TOKEN',
            'BadCertificate', 'BadCertificateEnvironment' => 'INVALID_CERTIFICATE',
            'ExpiredProviderToken' => 'EXPIRED_TOKEN',
            'Forbidden' => 'FORBIDDEN',
            'InvalidProviderToken' => 'INVALID_PROVIDER_TOKEN',
            'MissingDeviceToken' => 'MISSING_TOKEN',
            'MissingTopic' => 'MISSING_TOPIC',
            'PayloadTooLarge' => 'MESSAGE_TOO_BIG',
            'TopicDisallowed' => 'TOPIC_DISALLOWED',
            'BadMessageId' => 'BAD_MESSAGE_ID',
            'BadExpirationDate' => 'BAD_EXPIRATION',
            'BadPriority' => 'BAD_PRIORITY',
            'ServiceUnavailable' => 'SERVICE_UNAVAILABLE',
            'Shutdown' => 'SERVICE_SHUTDOWN',
            'InternalServerError' => 'INTERNAL_ERROR',
            default => 'UNKNOWN_ERROR',
        };
    }
}
