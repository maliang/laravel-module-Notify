<?php

namespace Modules\Notify\Channels;

use Modules\Notify\Contracts\NotifyChannel;
use Modules\Notify\Contracts\Notifiable;

class SmsChannel implements NotifyChannel
{
    public function getChannelName(): string
    {
        return 'sms';
    }

    public function send($notifiable, array $data): bool
    {
        $phone = $data['target'] ?? ($notifiable instanceof Notifiable ? $notifiable->getNotifiablePhone() : null);

        if (!$phone) {
            return false;
        }

        $driver = config('notify.sms.default', 'aliyun');
        $config = config("notify.sms.drivers.{$driver}", []);

        // 根据驱动调用对应的短信服务
        return match ($driver) {
            'aliyun' => $this->sendViaAliyun($phone, $data, $config),
            'tencent' => $this->sendViaTencent($phone, $data, $config),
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

    protected function sendViaAliyun(string $phone, array $data, array $config): bool
    {
        // TODO: 实现阿里云短信发送
        // 使用 AlibabaCloud SDK
        return true;
    }

    protected function sendViaTencent(string $phone, array $data, array $config): bool
    {
        // TODO: 实现腾讯云短信发送
        return true;
    }
}
