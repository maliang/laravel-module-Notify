<?php

namespace Modules\Notify\Channels;

use Modules\Notify\Contracts\NotifyChannel;
use Modules\Notify\Contracts\Notifiable;

class PushChannel implements NotifyChannel
{
    public function getChannelName(): string
    {
        return 'push';
    }

    public function send($notifiable, array $data): bool
    {
        $pushId = $data['target'] ?? ($notifiable instanceof Notifiable ? $notifiable->getNotifiablePushId() : null);

        if (!$pushId) {
            return false;
        }

        $driver = config('notify.push.default', 'jpush');
        $config = config("notify.push.drivers.{$driver}", []);

        $template = $data['template'] ?? null;
        $title = $template ? $template->renderSubject($data['data'] ?? []) : ($data['title'] ?? '通知');
        $content = $template ? $template->render($data['data'] ?? []) : ($data['content'] ?? '');

        return match ($driver) {
            'jpush' => $this->sendViaJpush($pushId, $title, $content, $config),
            'getui' => $this->sendViaGetui($pushId, $title, $content, $config),
            default => false,
        };
    }

    public function sendBatch(array $notifiables, array $data): array
    {
        $results = [];
        foreach ($notifiables as $notifiable) {
            $results[] = $this->send($notifiable, $data);
        }
        return $results;
    }

    protected function sendViaJpush(string $pushId, string $title, string $content, array $config): bool
    {
        // TODO: 实现极光推送
        return true;
    }

    protected function sendViaGetui(string $pushId, string $title, string $content, array $config): bool
    {
        // TODO: 实现个推
        return true;
    }
}
