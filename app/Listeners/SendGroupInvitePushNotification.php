<?php

namespace Modules\Notify\Listeners;

use Modules\Notify\Services\PushService;
use Modules\Notify\Contracts\PushPayload;
use Modules\Notify\Models\PushLog;

class SendGroupInvitePushNotification
{
    public function __construct(
        private PushService $pushService
    ) {}
    
    /**
     * 处理群组邀请事件
     * 
     * 注意：这里假设存在 GroupInviteSent 事件
     * 实际事件类需要根据 SocialChat 模块的实现来调整
     */
    public function handle($event): void
    {
        // 假设事件包含 invite 属性
        if (!isset($event->invite)) {
            return;
        }
        
        $invite = $event->invite;
        $inviter = $invite->inviter ?? $invite->from_user;
        $invitee = $invite->invitee ?? $invite->to_user;
        $group = $invite->group;
        
        if (!$inviter || !$invitee || !$group) {
            return;
        }
        
        $payload = new PushPayload(
            title: '群组邀请',
            body: "{$inviter->name} 邀请你加入群组 {$group->name}",
            data: [
                'type' => 'group_invite',
                'invite_id' => $invite->id,
                'group_id' => $group->id,
                'inviter_id' => $inviter->id,
                'inviter_type' => get_class($inviter),
            ]
        );
        
        $this->pushService->sendToUser($invitee, $payload, PushLog::TYPE_GROUP_INVITE);
    }
}
