<?php

namespace Modules\Notify\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Device extends Model
{
    protected $table = 'notify_devices';
    
    const TYPE_IOS = 'ios';
    const TYPE_ANDROID = 'android';
    const TYPE_WEB = 'web';
    
    const PROVIDER_FCM = 'fcm';
    const PROVIDER_APNS = 'apns';
    const PROVIDER_JPUSH = 'jpush';
    
    protected $fillable = [
        'user_type',
        'user_id',
        'device_id',
        'device_type',
        'device_name',
        'push_provider',
        'push_token',
        'app_version',
        'os_version',
        'is_active',
        'last_active_at',
        'settings',
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
        'settings' => 'array',
        'last_active_at' => 'datetime',
    ];
    
    /**
     * 获取设备所属用户
     */
    public function user(): MorphTo
    {
        return $this->morphTo('user', 'user_type', 'user_id');
    }
    
    /**
     * 作用域：仅活跃设备
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
    
    /**
     * 作用域：指定用户的设备
     */
    public function scopeForUser($query, $user)
    {
        return $query->where('user_type', get_class($user))
                     ->where('user_id', $user->id);
    }
    
    /**
     * 作用域：按推送提供商筛选
     */
    public function scopeByProvider($query, string $provider)
    {
        return $query->where('push_provider', $provider);
    }
    
    /**
     * 更新推送 token
     */
    public function updateToken(string $token): void
    {
        $this->update([
            'push_token' => $token,
            'last_active_at' => now(),
        ]);
    }
    
    /**
     * 停用设备
     */
    public function deactivate(): void
    {
        $this->update(['is_active' => false]);
    }
    
    /**
     * 检查是否处于免打扰模式
     */
    public function isDoNotDisturb(): bool
    {
        $settings = $this->settings ?? [];
        
        if (!isset($settings['do_not_disturb'])) {
            return false;
        }
        
        $dnd = $settings['do_not_disturb'];
        
        if (!($dnd['enabled'] ?? false)) {
            return false;
        }
        
        // 检查时间段
        if (isset($dnd['start_time']) && isset($dnd['end_time'])) {
            $now = now()->format('H:i');
            $start = $dnd['start_time'];
            $end = $dnd['end_time'];
            
            if ($start <= $end) {
                // 同一天内的时间段
                return $now >= $start && $now <= $end;
            } else {
                // 跨天的时间段
                return $now >= $start || $now <= $end;
            }
        }
        
        return true;
    }
}
