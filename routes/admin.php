<?php

use Illuminate\Support\Facades\Route;
use Modules\Notify\Http\Controllers\Admin\PushLogController;
use Modules\Notify\Http\Controllers\Admin\PushTemplateController;

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
|
| 推送管理后台 API 路由
|
*/

Route::prefix('api/admin/notify')->middleware(['auth:admin'])->group(function () {
    // 推送日志管理 (只读)
    Route::get('push-logs', [PushLogController::class, 'index']);
    Route::get('push-logs/{id}', [PushLogController::class, 'show']);
    Route::get('push-stats', [PushLogController::class, 'stats']);
    
    // 推送模板管理
    Route::get('push-templates', [PushTemplateController::class, 'index']);
    Route::post('push-templates', [PushTemplateController::class, 'store']);
    Route::get('push-templates/{id}', [PushTemplateController::class, 'show']);
    Route::put('push-templates/{id}', [PushTemplateController::class, 'update']);
    Route::delete('push-templates/{id}', [PushTemplateController::class, 'destroy']);
    Route::post('push-templates/{id}/preview', [PushTemplateController::class, 'preview']);
});
