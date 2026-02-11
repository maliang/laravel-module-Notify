<?php

namespace Modules\Notify\Channels;

use Illuminate\Support\Facades\Mail;
use Modules\Notify\Contracts\NotifyChannel;
use Modules\Notify\Contracts\Notifiable;

class EmailChannel implements NotifyChannel
{
    public function getChannelName(): string
    {
        return 'email';
    }

    public function send($notifiable, array $data): bool
    {
        $email = $data['target'] ?? ($notifiable instanceof Notifiable ? $notifiable->getNotifiableEmail() : null);

        if (!$email) {
            return false;
        }

        $template = $data['template'] ?? null;
        $subject = $template ? $template->renderSubject($data['data'] ?? []) : ($data['subject'] ?? '通知');
        $content = $template ? $template->render($data['data'] ?? []) : ($data['content'] ?? '');

        try {
            Mail::raw($content, function ($message) use ($email, $subject) {
                $message->to($email)->subject($subject);
            });
            return true;
        } catch (\Exception $e) {
            return false;
        }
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
