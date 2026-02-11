<?php

namespace Modules\Notify\Models;

use Illuminate\Database\Eloquent\Model;

class NotifyTemplate extends Model
{
    protected $table = 'notify_templates';

    protected $fillable = [
        'code',
        'name',
        'description',
        'channel',
        'subject',
        'content',
        'variables',
        'is_active',
    ];

    protected $casts = [
        'variables' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * 渲染模板内容
     */
    public function render(array $data): string
    {
        $content = $this->content;

        foreach ($data as $key => $value) {
            $content = str_replace('{' . $key . '}', $value, $content);
        }

        return $content;
    }

    /**
     * 渲染标题
     */
    public function renderSubject(array $data): string
    {
        $subject = $this->subject ?? '';

        foreach ($data as $key => $value) {
            $subject = str_replace('{' . $key . '}', $value, $subject);
        }

        return $subject;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOfChannel($query, string $channel)
    {
        return $query->where('channel', $channel);
    }
}
