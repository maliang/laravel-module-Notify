<?php

namespace Modules\Notify\Contracts;

class PushPayload
{
    public function __construct(
        public string $title,
        public string $body,
        public array $data = [],
        public ?string $sound = 'default',
        public ?int $badge = null,
        public ?string $image = null,
        public ?string $clickAction = null,
        public ?int $ttl = 86400, // 24 hours
        public string $priority = 'high'
    ) {}
    
    /**
     * 从数组创建 PushPayload
     */
    public static function fromArray(array $data): self
    {
        return new self(
            title: $data['title'] ?? '',
            body: $data['body'] ?? '',
            data: $data['data'] ?? [],
            sound: $data['sound'] ?? 'default',
            badge: $data['badge'] ?? null,
            image: $data['image'] ?? null,
            clickAction: $data['click_action'] ?? null,
            ttl: $data['ttl'] ?? 86400,
            priority: $data['priority'] ?? 'high'
        );
    }
    
    /**
     * 转换为数组
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'data' => $this->data,
            'sound' => $this->sound,
            'badge' => $this->badge,
            'image' => $this->image,
            'click_action' => $this->clickAction,
            'ttl' => $this->ttl,
            'priority' => $this->priority,
        ];
    }
}
