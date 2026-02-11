<?php

namespace Modules\Notify\Services;

use Modules\Notify\Contracts\Notifiable;
use Modules\Notify\Models\Message;
use Modules\Notify\Models\NotifyTemplate;
use Modules\Notify\Models\NotifyLog;
use Modules\Notify\Channels\SmsChannel;
use Modules\Notify\Channels\EmailChannel;
use Modules\Notify\Channels\PushChannel;
use Modules\Notify\Channels\InboxChannel;

class NotifyService
{
    protected array $channels = [];

    public function __construct()
    {
        $this->channels = [
            'sms' => new SmsChannel(),
            'email' => new EmailChannel(),
            'push' => new PushChannel(),
            'inbox' => new InboxChannel(),
        ];
    }

    /**
     * 发送通知
     *
     * @param Notifiable $notifiable 接收者
     * @param string $templateCode 模板代码
     * @param array $data 模板变量
     * @param array|null $channels 指定渠道，null则使用模板默认渠道
     */
    public function send(Notifiable $notifiable, string $templateCode, array $data = [], ?array $channels = null): array
    {
        $template = NotifyTemplate::where('code', $templateCode)->active()->first();

        if (!$template) {
            throw new \Exception("通知模板不存在: {$templateCode}");
        }

        $channels = $channels ?? [$template->channel];
        $results = [];

        foreach ($channels as $channel) {
            $results[$channel] = $this->sendViaChannel($notifiable, $template, $data, $channel);
        }

        return $results;
    }

    /**
     * 通过指定渠道发送
     */
    protected function sendViaChannel(Notifiable $notifiable, NotifyTemplate $template, array $data, string $channel): bool
    {
        // 检查用户通知偏好
        $preferences = $notifiable->getNotifyPreferences();
        if (!($preferences[$channel] ?? true)) {
            return false;
        }

        // 获取目标
        $target = match ($channel) {
            'sms' => $notifiable->getNotifiablePhone(),
            'email' => $notifiable->getNotifiableEmail(),
            'push' => $notifiable->getNotifiablePushId(),
            'inbox' => (string) $notifiable->getNotifiableId(),
            default => null,
        };

        if (!$target) {
            return false;
        }

        // 创建日志
        $log = NotifyLog::create([
            'user_id' => $notifiable->getNotifiableId(),
            'channel' => $channel,
            'template_code' => $template->code,
            'target' => $target,
            'subject' => $template->renderSubject($data),
            'content' => $template->render($data),
            'variables' => $data,
            'status' => 'pending',
        ]);

        try {
            $channelInstance = $this->channels[$channel] ?? null;
            if (!$channelInstance) {
                throw new \Exception("不支持的通知渠道: {$channel}");
            }

            $result = $channelInstance->send($notifiable, [
                'template' => $template,
                'data' => $data,
                'target' => $target,
            ]);

            if ($result) {
                $log->markAsSent();
            }

            return $result;
        } catch (\Exception $e) {
            $log->markAsFailed($e->getMessage());
            return false;
        }
    }

    /**
     * 发送站内信
     */
    public function sendInbox(int $userId, string $title, string $content, string $type = 'system', ?string $link = null, ?array $extra = null): Message
    {
        return Message::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'content' => $content,
            'link' => $link,
            'extra' => $extra,
        ]);
    }

    /**
     * 批量发送站内信
     */
    public function sendInboxBatch(array $userIds, string $title, string $content, string $type = 'system'): int
    {
        $messages = [];
        $now = now();

        foreach ($userIds as $userId) {
            $messages[] = [
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'content' => $content,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return Message::insert($messages) ? count($messages) : 0;
    }

    /**
     * 获取用户未读消息数
     */
    public function getUnreadCount(int $userId): int
    {
        return Message::where('user_id', $userId)->unread()->count();
    }

    /**
     * 获取用户消息列表
     */
    public function getMessages(int $userId, ?string $type = null, int $perPage = 20)
    {
        $query = Message::where('user_id', $userId)->orderByDesc('created_at');

        if ($type) {
            $query->ofType($type);
        }

        return $query->paginate($perPage);
    }

    /**
     * 标记消息已读
     */
    public function markAsRead(int $userId, ?array $messageIds = null): int
    {
        $query = Message::where('user_id', $userId)->unread();

        if ($messageIds) {
            $query->whereIn('id', $messageIds);
        }

        return $query->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    /**
     * 删除消息
     */
    public function deleteMessages(int $userId, array $messageIds): int
    {
        return Message::where('user_id', $userId)
            ->whereIn('id', $messageIds)
            ->delete();
    }
}
