<?php

use Illuminate\Support\Facades\Route;
use Modules\Notify\Http\Controllers\Admin\TemplateController;
use Modules\Notify\Http\Controllers\Admin\MessageController as AdminMessageController;
use Modules\Notify\Http\Controllers\MessageController;

/*
|--------------------------------------------------------------------------
| 后台管理 API 路由
|--------------------------------------------------------------------------
*/
Route::prefix('api/admin/notify')->middleware(['auth:admin', \Lartrix\Middleware\Authenticate::class])->group(function () {
    Route::resource('templates', TemplateController::class)->parameters(['templates' => 'id'])->except(['create', 'edit']);
    Route::resource('messages', AdminMessageController::class)->parameters(['messages' => 'id'])->except(['create', 'edit', 'store', 'update']);
    Route::post('messages/batch', [AdminMessageController::class, 'sendBatch']);
});

/*
|--------------------------------------------------------------------------
| 用户消息 API
|--------------------------------------------------------------------------
*/
Route::prefix('api/notify')->middleware(['auth:member'])->group(function () {
    Route::get('messages', [MessageController::class, 'index']);
    Route::get('messages/unread-count', [MessageController::class, 'unreadCount']);
    Route::post('messages/read', [MessageController::class, 'markAsRead']);
    Route::delete('messages', [MessageController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| 设备管理 API
|--------------------------------------------------------------------------
*/
use Modules\Notify\Http\Controllers\DeviceController;

Route::prefix('api/notify')->middleware(['auth:sanctum'])->group(function () {
    // 设备管理
    Route::post('devices', [DeviceController::class, 'store']);
    Route::get('devices', [DeviceController::class, 'index']);
    Route::put('devices/{deviceId}/token', [DeviceController::class, 'updateToken']);
    Route::put('devices/{deviceId}/settings', [DeviceController::class, 'updateSettings']);
    Route::delete('devices/{deviceId}', [DeviceController::class, 'destroy']);
});
