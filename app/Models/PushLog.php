<?php

namespace Modules\Notify\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushLog extends Model
{
    protected $table = 'notify_push_logs';
    
    const STATUS_PENDING = 'pending';
    const STATUS_SENT = 'sent';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_FAILED = 'failed';
    
    const TYPE_MESSAGE = 'message';
    const TYPE_FRIEND_REQUEST = 'friend_request';
    const TYPE_GROUP_INVITE = 'group_invite';
    const TYPE_SYSTEM = 'system';
    
    protected $fillable = [
        'user_type',
        'user_id',
        'device_id',
        'push_provider',
        'message_type',
        'title',
        'body',
        'data',
        'status',
        'provider_message_id',
        'error_message',
        'sent_at',
        'delivered_at',
    ];
    
    protected $casts = [
        'data' => 'array',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];
    
    /**
     * 获取推送目标用户
     */
    public function user(): MorphTo
    {
        return $this->morphTo('user', 'user_type', 'user_id');
    }
    
    /**
     * 获取关联设备
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id');
    }
    
    /**
     * 标记为已发送
     */
    public function markSent(string $providerMessageId): void
    {
        $this->update([
            'status' => self::STATUS_SENT,
            'provider_message_id' => $providerMessageId,
            'sent_at' => now(),
        ]);
    }
    
    /**
     * 标记为已送达
     */
    public function markDelivered(): void
    {
        $this->update([
            'status' => self::STATUS_DELIVERED,
            'delivered_at' => now(),
        ]);
    }
    
    /**
     * 标记为失败
     */
    public function markFailed(string $error): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'error_message' => $error,
        ]);
    }
}
