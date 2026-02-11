<?php

namespace Modules\Notify\Services;

use Modules\Notify\Models\Device;
use Modules\Notify\Models\PushLog;
use Modules\Notify\Models\PushTemplate;
use Modules\Notify\Contracts\PushProvider;
use Modules\Notify\Contracts\PushPayload;
use Modules\Notify\PushProviders\FcmProvider;
use Modules\Notify\PushProviders\ApnsProvider;
use Modules\Notify\PushProviders\JpushProvider;
use Modules\Notify\Jobs\SendBatchPushJob;

class PushService
{
    private array $providers = [];
    
    public function __construct()
    {
        // 根据配置初始化启用的 providers
        if (config('notify.push.fcm.enabled')) {
            $this->providers['fcm'] = new FcmProvider();
        }
        if (config('notify.push.apns.enabled')) {
            $this->providers['apns'] = new ApnsProvider();
        }
        if (config('notify.push.jpush.enabled')) {
            $this->providers['jpush'] = new JpushProvider();
        }
    }
    
    /**
     * 发送推送给用户 (所有设备)
     * 
     * @param mixed $user 用户对象
     * @param PushPayload $payload 推送内容
     * @param string $messageType 消息类型
     * @return array<PushLog> 推送日志列表
     */
    public function sendToUser($user, PushPayload $payload, string $messageType = 'system'): array
    {
        $devices = Device::forUser($user)->active()->get();
        $results = [];
        
        foreach ($devices as $device) {
            if ($device->isDoNotDisturb()) {
                continue;
            }
            
            $result = $this->sendToDevice($device, $payload, $messageType);
            $results[] = $result;
        }
        
        return $results;
    }
    
    /**
     * 发送推送给单个设备
     * 
     * @param Device $device 设备对象
     * @param PushPayload $payload 推送内容
     * @param string $messageType 消息类型
     * @return PushLog 推送日志
     */
    public function sendToDevice(Device $device, PushPayload $payload, string $messageType = 'system'): PushLog
    {
        $provider = $this->providers[$device->push_provider] ?? null;
        
        $log = PushLog::create([
            'user_type' => $device->user_type,
            'user_id' => $device->user_id,
            'device_id' => $device->id,
            'push_provider' => $device->push_provider,
            'message_type' => $messageType,
            'title' => $payload->title,
            'body' => $payload->body,
            'data' => $payload->data,
            'status' => PushLog::STATUS_PENDING,
        ]);
        
        if (!$provider) {
            $log->markFailed('Provider not available');
            return $log;
        }
        
        try {
            $result = $provider->send($device->push_token, $payload);
            
            if ($result->success) {
                $log->markSent($result->messageId);
            } else {
                $log->markFailed($result->error);
                
                // Token 无效时停用设备
                if ($result->errorCode === 'INVALID_TOKEN') {
                    $device->deactivate();
                }
            }
        } catch (\Exception $e) {
            $log->markFailed($e->getMessage());
        }
        
        return $log;
    }
    
    /**
     * 使用模板发送
     * 
     * @param mixed $user 用户对象
     * @param string $templateCode 模板代码
     * @param array $data 模板变量数据
     * @param string $messageType 消息类型
     * @return array<PushLog> 推送日志列表
     */
    public function sendWithTemplate($user, string $templateCode, array $data, string $messageType = 'system'): array
    {
        $template = PushTemplate::where('code', $templateCode)
            ->where('is_active', true)
            ->first();
        
        if (!$template) {
            throw new \InvalidArgumentException("Template not found: {$templateCode}");
        }
        
        $rendered = $template->render($data);
        $payload = new PushPayload(
            title: $rendered['title'],
            body: $rendered['body'],
            data: $data
        );
        
        return $this->sendToUser($user, $payload, $messageType);
    }
    
    /**
     * 批量发送 (异步队列)
     * 
     * @param array $users 用户对象列表
     * @param PushPayload $payload 推送内容
     * @param string $messageType 消息类型
     */
    public function sendBatch(array $users, PushPayload $payload, string $messageType = 'system'): void
    {
        $userIds = [];
        $userType = null;
        
        foreach ($users as $user) {
            if ($userType === null) {
                $userType = get_class($user);
            }
            $userIds[] = $user->id;
        }
        
        if (empty($userIds) || !$userType) {
            return;
        }
        
        // 分发到队列处理
        dispatch(new SendBatchPushJob($userIds, $userType, $payload->toArray(), $messageType));
    }
    
    /**
     * 获取可用的推送提供商
     * 
     * @return array<string, PushProvider>
     */
    public function getProviders(): array
    {
        return $this->providers;
    }
    
    /**
     * 获取指定推送提供商
     */
    public function getProvider(string $name): ?PushProvider
    {
        return $this->providers[$name] ?? null;
    }
}
