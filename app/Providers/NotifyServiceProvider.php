<?php

namespace Modules\Notify\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Modules\Notify\Services\NotifyService;
use Modules\Notify\Services\PushService;
use Modules\Notify\Services\DeviceService;
use Modules\Notify\Listeners\SendMessagePushNotification;
use Modules\Notify\Listeners\SendFriendRequestPushNotification;
use Modules\Notify\Listeners\SendGroupInvitePushNotification;
use Modules\RealtimeMsg\Events\MessageSent;

class NotifyServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Notify';
    protected string $moduleNameLower = 'notify';

    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/config.php',
            $this->moduleNameLower
        );

        // 注册服务
        $this->app->singleton(NotifyService::class);
        $this->app->singleton(PushService::class);
        $this->app->singleton(DeviceService::class);
    }

    public function boot(): void
    {
        $this->registerConfig();
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');
        $this->loadRoutesFrom(__DIR__ . '/../../routes/api.php');
        $this->loadRoutesFrom(__DIR__ . '/../../routes/admin.php');
        $this->registerEventListeners();
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/config.php' => config_path($this->moduleNameLower . '.php'),
        ], 'notify-config');
    }

    /**
     * 注册事件监听器
     */
    protected function registerEventListeners(): void
    {
        // 监听消息发送事件，发送推送通知
        Event::listen(MessageSent::class, SendMessagePushNotification::class);
        
        // 监听好友请求事件 (如果存在)
        if (class_exists(\Modules\SocialChat\Events\FriendRequestSent::class)) {
            Event::listen(
                \Modules\SocialChat\Events\FriendRequestSent::class,
                SendFriendRequestPushNotification::class
            );
        }
        
        // 监听群组邀请事件 (如果存在)
        if (class_exists(\Modules\SocialChat\Events\GroupInviteSent::class)) {
            Event::listen(
                \Modules\SocialChat\Events\GroupInviteSent::class,
                SendGroupInvitePushNotification::class
            );
        }
    }

    public function provides(): array
    {
        return [
            NotifyService::class,
            PushService::class,
            DeviceService::class,
        ];
    }
}
