<?php

namespace Modules\Notify\Listeners;

use Modules\Notify\Services\PushService;
use Modules\Notify\Contracts\PushPayload;
use Modules\Notify\Models\PushLog;

class SendFriendRequestPushNotification
{
    public function __construct(
        private PushService $pushService
    ) {}
    
    /**
     * 处理好友请求发送事件
     * 
     * 注意：这里假设存在 FriendRequestSent 事件
     * 实际事件类需要根据 SocialChat 模块的实现来调整
     */
    public function handle($event): void
    {
        // 假设事件包含 friendRequest 属性
        if (!isset($event->friendRequest)) {
            return;
        }
        
        $request = $event->friendRequest;
        $fromUser = $request->fromUser ?? $request->from_user;
        $toUser = $request->toUser ?? $request->to_user;
        
        if (!$fromUser || !$toUser) {
            return;
        }
        
        $payload = new PushPayload(
            title: '新的好友请求',
            body: "{$fromUser->name} 请求添加你为好友",
            data: [
                'type' => 'friend_request',
                'request_id' => $request->id,
                'from_user_id' => $fromUser->id,
                'from_user_type' => get_class($fromUser),
            ]
        );
        
        $this->pushService->sendToUser($toUser, $payload, PushLog::TYPE_FRIEND_REQUEST);
    }
}
