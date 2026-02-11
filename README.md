# Notify 通知模块

## 模块简介

Notify 是一个通用的通知模块，提供统一的多渠道通知发送能力。支持短信、邮件、推送通知和站内信四种通知方式，基于模板系统实现灵活的消息定制，并记录完整的发送日志。

**模块类型**: Foundation（基础层）  
**优先级**: 20  
**关键词**: notify, sms, email, push, message

## 核心功能

- ✅ 多渠道通知（短信、邮件、推送、站内信）
- ✅ 模板系统（支持变量替换）
- ✅ 用户通知偏好管理
- ✅ 发送日志记录
- ✅ 批量发送支持
- ✅ 推送设备管理
- ✅ 消息已读/未读状态
- ✅ 异步队列发送

## 安装

### 1. 启用模块

```bash
php artisan module:enable Notify
```

### 2. 运行迁移

```bash
php artisan module:migrate Notify
```

### 3. 发布配置（可选）

```bash
php artisan vendor:publish --tag=notify-config
```

## 配置说明

配置文件位置：`config/notify.php`

### 外部模型配置

本模块的用户关联支持配置化，可通过环境变量或配置文件自定义：

**通过环境变量**：

```env
# .env
NOTIFY_USER_MODEL=App\Models\User
```

**通过配置文件**：

```php
// config/notify.php
'models' => [
    'user' => App\Models\User::class,
],
'fields' => [
    'user' => [
        'name' => 'name',      // 用户名称字段
        'display' => 'name',   // 用户显示名称字段
    ],
],
```

这使得 Notify 模块可以独立部署，无需依赖 Member 模块。

### 短信配置

```php
'sms' => [
    'default' => env('SMS_DRIVER', 'aliyun'),
    'drivers' => [
        'aliyun' => [
            'access_key' => env('ALIYUN_SMS_ACCESS_KEY'),
            'secret_key' => env('ALIYUN_SMS_SECRET_KEY'),
            'sign_name' => env('ALIYUN_SMS_SIGN_NAME'),
        ],
        'tencent' => [
            'app_id' => env('TENCENT_SMS_APP_ID'),
            'app_key' => env('TENCENT_SMS_APP_KEY'),
            'sign_name' => env('TENCENT_SMS_SIGN_NAME'),
        ],
    ],
],
```

### 邮件配置

使用 Laravel 内置的邮件配置（`config/mail.php`）。

### 推送配置

```php
'push' => [
    'default' => env('PUSH_DRIVER', 'jpush'),
    'fcm' => [
        'enabled' => env('FCM_ENABLED', false),
        'server_key' => env('FCM_SERVER_KEY'),
    ],
    'apns' => [
        'enabled' => env('APNS_ENABLED', false),
        'key_id' => env('APNS_KEY_ID'),
        'team_id' => env('APNS_TEAM_ID'),
        'bundle_id' => env('APNS_BUNDLE_ID'),
        'key_path' => env('APNS_KEY_PATH'),
    ],
    'jpush' => [
        'enabled' => env('JPUSH_ENABLED', true),
        'app_key' => env('JPUSH_APP_KEY'),
        'master_secret' => env('JPUSH_MASTER_SECRET'),
    ],
],
```

### 环境变量

```env
# 短信配置
SMS_DRIVER=aliyun
ALIYUN_SMS_ACCESS_KEY=your_access_key
ALIYUN_SMS_SECRET_KEY=your_secret_key
ALIYUN_SMS_SIGN_NAME=your_sign_name

# 推送配置
PUSH_DRIVER=jpush
JPUSH_ENABLED=true
JPUSH_APP_KEY=your_app_key
JPUSH_MASTER_SECRET=your_master_secret

# FCM（Firebase Cloud Messaging）
FCM_ENABLED=false
FCM_SERVER_KEY=your_server_key

# APNs（Apple Push Notification service）
APNS_ENABLED=false
APNS_KEY_ID=your_key_id
APNS_TEAM_ID=your_team_id
APNS_BUNDLE_ID=com.example.app
APNS_KEY_PATH=/path/to/AuthKey.p8
```

## 使用示例

### 1. 实现 Notifiable 接口

```php
use Modules\Notify\Contracts\Notifiable;

class Member extends Model implements Notifiable
{
    public function getNotifiableId(): int
    {
        return $this->id;
    }
    
    public function getNotifiablePhone(): ?string
    {
        return $this->phone;
    }
    
    public function getNotifiableEmail(): ?string
    {
        return $this->email;
    }
    
    public function getNotifiablePushId(): ?string
    {
        return $this->push_token;
    }
    
    public function getNotifyPreferences(): array
    {
        return [
            'sms' => $this->notify_sms ?? true,
            'email' => $this->notify_email ?? true,
            'push' => $this->notify_push ?? true,
            'inbox' => $this->notify_inbox ?? true,
        ];
    }
}
```

### 2. 创建通知模板

```php
use Modules\Notify\Models\NotifyTemplate;

NotifyTemplate::create([
    'code' => 'order_paid',
    'name' => '订单支付成功通知',
    'description' => '用户支付订单后发送',
    'channel' => 'inbox',  // sms, email, push, inbox
    'subject' => '订单支付成功',
    'content' => '您的订单 {order_no} 已支付成功，金额 {amount} 元。',
    'variables' => ['order_no', 'amount'],
    'is_active' => true,
]);
```

### 3. 发送通知（使用模板）

```php
use Modules\Notify\Services\NotifyService;

$notify = app(NotifyService::class);

// 发送给单个用户（使用模板默认渠道）
$notify->send($user, 'order_paid', [
    'order_no' => 'ORD20240101001',
    'amount' => '99.00',
]);

// 指定发送渠道
$notify->send($user, 'order_paid', [
    'order_no' => 'ORD20240101001',
    'amount' => '99.00',
], ['sms', 'inbox']);  // 同时发送短信和站内信
```

### 4. 发送站内信

```php
use Modules\Notify\Services\NotifyService;

$notify = app(NotifyService::class);

// 发送单条站内信
$message = $notify->sendInbox(
    userId: $userId,
    title: '系统通知',
    content: '您有一条新消息',
    type: 'system',  // system, order, activity 等
    link: '/orders/123',  // 可选，点击跳转链接
    extra: ['order_id' => 123]  // 可选，额外数据
);

// 批量发送站内信
$count = $notify->sendInboxBatch(
    userIds: [1, 2, 3, 4, 5],
    title: '活动通知',
    content: '新年活动开始了！',
    type: 'activity'
);
```

### 5. 查询用户消息

```php
use Modules\Notify\Services\NotifyService;

$notify = app(NotifyService::class);

// 获取未读消息数
$unreadCount = $notify->getUnreadCount($userId);

// 获取消息列表（分页）
$messages = $notify->getMessages($userId, type: 'system', perPage: 20);

// 获取特定类型消息
$orderMessages = $notify->getMessages($userId, type: 'order');

// 标记消息已读
$notify->markAsRead($userId, messageIds: [1, 2, 3]);

// 标记所有消息已读
$notify->markAsRead($userId);

// 删除消息
$notify->deleteMessages($userId, messageIds: [1, 2, 3]);
```

### 6. 推送通知

```php
use Modules\Notify\Services\PushService;
use Modules\Notify\Contracts\PushPayload;

$push = app(PushService::class);

// 创建推送内容
$payload = new PushPayload(
    title: '新消息',
    body: '您有一条新的订单消息',
    data: ['order_id' => 123, 'type' => 'order']
);

// 发送给用户的所有设备
$logs = $push->sendToUser($user, $payload, messageType: 'order');

// 使用模板发送
$logs = $push->sendWithTemplate(
    user: $user,
    templateCode: 'order_paid',
    data: ['order_no' => 'ORD001', 'amount' => '99.00'],
    messageType: 'order'
);

// 批量发送（异步队列）
$push->sendBatch(
    users: [$user1, $user2, $user3],
    payload: $payload,
    messageType: 'system'
);
```

### 7. 设备管理

```php
use Modules\Notify\Services\DeviceService;

$deviceService = app(DeviceService::class);

// 注册设备
$device = $deviceService->register(
    userId: $user->id,
    userType: 'member',
    pushToken: 'device_push_token_here',
    pushProvider: 'fcm',  // fcm, apns, jpush
    platform: 'android',  // android, ios, web
    deviceInfo: [
        'model' => 'iPhone 13',
        'os_version' => 'iOS 15.0',
        'app_version' => '1.0.0',
    ]
);

// 更新设备 Token
$deviceService->updateToken($device, 'new_push_token');

// 停用设备
$device->deactivate();

// 设置免打扰时间
$device->setDoNotDisturb(startTime: '22:00', endTime: '08:00');
```

### 8. 查询发送日志

```php
use Modules\Notify\Models\NotifyLog;
use Modules\Notify\Models\PushLog;

// 查询通知日志
$logs = NotifyLog::where('user_id', $userId)
    ->where('channel', 'sms')
    ->where('status', 'sent')
    ->orderByDesc('created_at')
    ->get();

// 查询推送日志
$pushLogs = PushLog::where('user_id', $userId)
    ->where('message_type', 'order')
    ->orderByDesc('created_at')
    ->get();
```

## API 路由

### 前台 API

```
GET    /api/messages                    - 获取消息列表
GET    /api/messages/unread-count       - 获取未读消息数
POST   /api/messages/{id}/read          - 标记消息已读
POST   /api/messages/read-all           - 标记所有消息已读
DELETE /api/messages                    - 删除消息

POST   /api/devices                     - 注册设备
PUT    /api/devices/{id}                - 更新设备信息
DELETE /api/devices/{id}                - 删除设备
```

### 后台 API

```
GET    /admin/notify/templates          - 通知模板列表
POST   /admin/notify/templates          - 创建模板
PUT    /admin/notify/templates/{id}     - 更新模板
DELETE /admin/notify/templates/{id}     - 删除模板

GET    /admin/notify/logs               - 通知日志列表
GET    /admin/push/logs                 - 推送日志列表
```

## 数据库表结构

### notify_templates 表（通知模板）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| code | string | 模板代码（唯一） |
| name | string | 模板名称 |
| description | string | 描述 |
| channel | string | 渠道（sms/email/push/inbox） |
| subject | string | 标题（邮件、推送使用） |
| content | text | 内容模板 |
| variables | json | 变量列表 |
| is_active | boolean | 是否启用 |

### notify_messages 表（站内信）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| user_id | bigint | 用户 ID |
| type | string | 消息类型 |
| title | string | 标题 |
| content | text | 内容 |
| link | string | 跳转链接 |
| extra | json | 额外数据 |
| is_read | boolean | 是否已读 |
| read_at | timestamp | 阅读时间 |

### notify_logs 表（通知日志）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| user_id | bigint | 用户 ID |
| channel | string | 渠道 |
| template_code | string | 模板代码 |
| target | string | 目标（手机号/邮箱/设备ID） |
| subject | string | 标题 |
| content | text | 内容 |
| variables | json | 变量数据 |
| status | string | 状态（pending/sent/failed） |
| error_message | text | 错误信息 |
| third_party_id | string | 第三方返回 ID |
| sent_at | timestamp | 发送时间 |

### devices 表（推送设备）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| user_id | bigint | 用户 ID |
| user_type | string | 用户类型 |
| push_token | string | 推送 Token |
| push_provider | string | 推送服务商（fcm/apns/jpush） |
| platform | string | 平台（android/ios/web） |
| device_info | json | 设备信息 |
| is_active | boolean | 是否激活 |
| dnd_start | time | 免打扰开始时间 |
| dnd_end | time | 免打扰结束时间 |

### push_logs 表（推送日志）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| user_id | bigint | 用户 ID |
| user_type | string | 用户类型 |
| device_id | bigint | 设备 ID |
| push_provider | string | 推送服务商 |
| message_type | string | 消息类型 |
| title | string | 标题 |
| body | text | 内容 |
| data | json | 附加数据 |
| status | string | 状态 |
| message_id | string | 第三方消息 ID |
| error | text | 错误信息 |

## 扩展开发

### 自定义通知渠道

1. 创建渠道类实现 `NotifyChannel` 接口：

```php
namespace App\Channels;

use Modules\Notify\Contracts\NotifyChannel;

class WechatChannel implements NotifyChannel
{
    public function getChannelName(): string
    {
        return 'wechat';
    }
    
    public function send($notifiable, array $data): bool
    {
        // 实现微信通知发送逻辑
        return true;
    }
    
    public function sendBatch(array $notifiables, array $data): array
    {
        // 实现批量发送
        return [];
    }
}
```

2. 在 `NotifyService` 中注册渠道：

```php
$this->channels['wechat'] = new WechatChannel();
```

## 常见问题

### 1. 短信发送失败

检查短信服务商配置是否正确，查看 `notify_logs` 表中的 `error_message` 字段。

### 2. 推送未收到

- 检查设备是否激活（`is_active = true`）
- 检查是否在免打扰时间段
- 检查推送 Token 是否有效
- 查看 `push_logs` 表中的错误信息

### 3. 模板变量未替换

确保传入的变量名与模板中定义的变量名一致（使用 `{variable_name}` 格式）。

## 依赖模块

- **Member**: 用户关联（可选）

## 技术栈

- Laravel Notification
- Laravel Mail
- Laravel Queue
- 短信服务商 SDK（阿里云、腾讯云）
- 推送服务 SDK（FCM、APNs、极光推送）
