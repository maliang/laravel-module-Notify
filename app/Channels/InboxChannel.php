<?php

namespace Modules\Notify\Channels;

use Modules\Notify\Contracts\NotifyChannel;
use Modules\Notify\Contracts\Notifiable;
use Modules\Notify\Models\Message;

class InboxChannel implements NotifyChannel
{
    public function getChannelName(): string
    {
        return 'inbox';
    }

    public function send($notifiable, array $data): bool
    {
        $userId = $data['target'] ?? ($notifiable instanceof Notifiable ? $notifiable->getNotifiableId() : null);

        if (!$userId) {
            return false;
        }

        $template = $data['template'] ?? null;
        $title = $template ? $template->renderSubject($data['data'] ?? []) : ($data['title'] ?? '通知');
        $content = $template ? $template->render($data['data'] ?? []) : ($data['content'] ?? '');

        Message::create([
            'user_id' => $userId,
            'type' => $data['type'] ?? 'system',
            'title' => $title,
            'content' => $content,
            'link' => $data['link'] ?? null,
            'extra' => $data['extra'] ?? null,
        ]);

        return true;
    }

    public function sendBatch(array $notifiables, array $data): array
    {
        $results = [];
        foreach ($notifiables as $notifiable) {
            $results[] = $this->send($notifiable, $data);
        }
        return $results;
    }
}
