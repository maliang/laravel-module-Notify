<?php

namespace Modules\Notify\Listeners;

use Modules\Notify\Services\PushService;
use Modules\Notify\Contracts\PushPayload;
use Modules\Notify\Models\PushLog;
use Modules\RealtimeMsg\Events\MessageSent;
use Illuminate\Support\Str;

class SendMessagePushNotification
{
    public function __construct(
        private PushService $pushService
    ) {}
    
    /**
     * 处理消息发送事件
     */
    public function handle(MessageSent $event): void
    {
        $message = $event->message;
        $conversation = $message->conversation;
        $sender = $message->sender;
        
        // 获取需要推送的参与者 (排除发送者)
        $participants = $conversation->participants()
            ->where(function ($query) use ($sender) {
                $query->where('participantable_type', '!=', get_class($sender))
                      ->orWhere('participantable_id', '!=', $sender->id);
            })
            ->get();
        
        foreach ($participants as $participant) {
            $user = $participant->participantable;
            
            // 检查用户是否在线 (在线则不推送)
            if ($this->isUserOnline($user)) {
                continue;
            }
            
            // 检查用户是否静音了该会话
            if ($participant->is_muted) {
                continue;
            }
            
            $payload = new PushPayload(
                title: $sender->name ?? '新消息',
                body: $this->getMessagePreview($message),
                data: [
                    'type' => 'message',
                    'conversation_id' => $conversation->id,
                    'message_id' => $message->id,
                    'sender_id' => $sender->id,
                    'sender_type' => get_class($sender),
                ]
            );
            
            $this->pushService->sendToUser($user, $payload, PushLog::TYPE_MESSAGE);
        }
    }
    
    /**
     * 获取消息预览文本
     */
    private function getMessagePreview($message): string
    {
        return match($message->type) {
            'text' => Str::limit($message->content, 50),
            'image' => '[图片]',
            'file' => '[文件]',
            'audio' => '[语音]',
            'video' => '[视频]',
            'location' => '[位置]',
            default => '[消息]',
        };
    }
    
    /**
     * 检查用户是否在线
     */
    private function isUserOnline($user): bool
    {
        // 检查 Redis 缓存或 PresenceService
        // 这里简化处理，实际应该调用 PresenceService
        try {
            if (class_exists(\Modules\Notify\Services\PresenceService::class)) {
                return app(\Modules\Notify\Services\PresenceService::class)->isOnline($user);
            }
        } catch (\Exception $e) {
            // 如果服务不存在，默认认为不在线
        }
        
        return false;
    }
}
