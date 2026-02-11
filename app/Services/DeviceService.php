<?php

namespace Modules\Notify\Services;

use Modules\Notify\Models\Device;
use Illuminate\Support\Collection;

class DeviceService
{
    /**
     * 注册或更新设备
     */
    public function registerDevice($user, array $data): Device
    {
        return Device::updateOrCreate(
            [
                'user_type' => get_class($user),
                'user_id' => $user->id,
                'device_id' => $data['device_id'],
            ],
            [
                'device_type' => $data['device_type'],
                'device_name' => $data['device_name'] ?? null,
                'push_provider' => $data['push_provider'],
                'push_token' => $data['push_token'],
                'app_version' => $data['app_version'] ?? null,
                'os_version' => $data['os_version'] ?? null,
                'is_active' => true,
                'last_active_at' => now(),
            ]
        );
    }
    
    /**
     * 注销设备
     */
    public function unregisterDevice($user, string $deviceId): void
    {
        Device::forUser($user)
            ->where('device_id', $deviceId)
            ->delete();
    }
    
    /**
     * 更新推送 token
     */
    public function updateToken($user, string $deviceId, string $newToken): void
    {
        $device = Device::forUser($user)
            ->where('device_id', $deviceId)
            ->first();
        
        if ($device) {
            $device->updateToken($newToken);
        }
    }
    
    /**
     * 获取用户设备列表
     */
    public function getUserDevices($user): Collection
    {
        return Device::forUser($user)->active()->get();
    }
    
    /**
     * 更新设备设置 (免打扰等)
     */
    public function updateSettings($user, string $deviceId, array $settings): void
    {
        $device = Device::forUser($user)
            ->where('device_id', $deviceId)
            ->first();
        
        if ($device) {
            $currentSettings = $device->settings ?? [];
            $device->update([
                'settings' => array_merge($currentSettings, $settings)
            ]);
        }
    }
    
    /**
     * 清理过期设备 (超过指定天数未活跃)
     */
    public function cleanupInactiveDevices(int $days = 90): int
    {
        $threshold = now()->subDays($days);
        
        return Device::where('last_active_at', '<', $threshold)
            ->orWhereNull('last_active_at')
            ->delete();
    }
}
