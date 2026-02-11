<?php

namespace Modules\Notify\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Notify\Services\DeviceService;

class DeviceController extends Controller
{
    public function __construct(
        private DeviceService $deviceService
    ) {}
    
    /**
     * 注册设备
     * POST /api/notify/devices
     */
    public function store(Request $request): array
    {
        $validated = $request->validate([
            'device_id' => 'required|string|max:128',
            'device_type' => 'required|in:ios,android,web',
            'device_name' => 'nullable|string|max:64',
            'push_provider' => 'required|in:fcm,apns,jpush',
            'push_token' => 'required|string|max:512',
            'app_version' => 'nullable|string|max:32',
            'os_version' => 'nullable|string|max:32',
        ]);
        
        $device = $this->deviceService->registerDevice($request->user(), $validated);
        
        return [
            'success' => true,
            'message' => '设备注册成功',
            'data' => $device,
        ];
    }
    
    /**
     * 获取我的设备列表
     * GET /api/notify/devices
     */
    public function index(Request $request): array
    {
        $devices = $this->deviceService->getUserDevices($request->user());
        
        return [
            'success' => true,
            'data' => $devices,
        ];
    }
    
    /**
     * 更新推送 token
     * PUT /api/notify/devices/{deviceId}/token
     */
    public function updateToken(Request $request, string $deviceId): array
    {
        $validated = $request->validate([
            'push_token' => 'required|string|max:512',
        ]);
        
        $this->deviceService->updateToken(
            $request->user(),
            $deviceId,
            $validated['push_token']
        );
        
        return [
            'success' => true,
            'message' => '推送 token 更新成功',
        ];
    }
    
    /**
     * 更新设备设置
     * PUT /api/notify/devices/{deviceId}/settings
     */
    public function updateSettings(Request $request, string $deviceId): array
    {
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.do_not_disturb' => 'nullable|array',
            'settings.do_not_disturb.enabled' => 'nullable|boolean',
            'settings.do_not_disturb.start_time' => 'nullable|string',
            'settings.do_not_disturb.end_time' => 'nullable|string',
        ]);
        
        $this->deviceService->updateSettings(
            $request->user(),
            $deviceId,
            $validated['settings']
        );
        
        return [
            'success' => true,
            'message' => '设备设置更新成功',
        ];
    }
    
    /**
     * 注销设备
     * DELETE /api/notify/devices/{deviceId}
     */
    public function destroy(Request $request, string $deviceId): array
    {
        $this->deviceService->unregisterDevice($request->user(), $deviceId);
        
        return [
            'success' => true,
            'message' => '设备注销成功',
        ];
    }
}
