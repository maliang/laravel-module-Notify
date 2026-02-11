# Notify 模块 - AI 代理开发指南

## 模块概述

**模块名称**: Notify  
**模块别名**: notify  
**模块类型**: Foundation（基础层）  
**优先级**: 20  
**描述**: 通用通知模块，提供短信、邮件、站内信、推送等通知能力

### 核心职责

1. **多渠道通知**: 统一接口支持短信、邮件、推送、站内信
2. **模板管理**: 可配置的通知模板，支持变量替换
3. **用户偏好**: 尊重用户的通知渠道偏好设置
4. **日志记录**: 完整记录所有通知发送日志
5. **推送管理**: 设备注册、Token 管理、免打扰设置
6. **批量发送**: 支持批量发送和异步队列处理

### 设计原则

- **渠道抽象**: 通过 `NotifyChannel` 接口统一不同通知渠道
- **模板驱动**: 基于模板系统实现内容管理和复用
- **用户中心**: 通过 `Notifiable` 接口获取用户通知信息
- **异步处理**: 批量通知使用队列异步处理
- **完整追踪**: 记录所有通知的发送状态和结果

## 目录结构

```
Notify/
├── app/
│   ├── Channels/                        # 通知渠道实现
│   │   ├── SmsChannel.php               # 短信渠道
│   │   ├── EmailChannel.php             # 邮件渠道
│   │   ├── PushChannel.php              # 推送渠道
│   │   └── InboxChannel.php             # 站内信渠道
│   ├── Console/
│   │   └── Commands/
│   │       ├── Install.php              # 安装命令
│   │       └── Uninstall.php            # 卸载命令
│   ├── Contracts/
│   │   ├── NotifyChannel.php            # 通知渠道接口
│   │   ├── Notifiable.php               # 可通知接口
│   │   ├── PushProvider.php             # 推送服务商接口
│   │   ├── PushPayload.php              # 推送内容接口
│   │   └── PushResult.php               # 推送结果接口
│   ├── Http/
│   │   └── Controllers/
│   │       ├── DeviceController.php     # 设备管理控制器
│   │       └── Admin/
│   │           ├── PushTemplateController.php
│   │           └── PushLogController.php
│   ├── Jobs/
│   │   └── SendBatchPushJob.php         # 批量推送任务
│   ├── Listeners/                       # 事件监听器
│   │   ├── SendMessagePushNotification.php
│   │   ├── SendFriendRequestPushNotification.php
│   │   └── SendGroupInvitePushNotification.php
│   ├── Models/
│   │   ├── Message.php                  # 站内信模型
│   │   ├── NotifyTemplate.php           # 通知模板
│   │   ├── NotifyLog.php                # 通知日志
│   │   ├── Device.php                   # 推送设备
│   │   ├── PushTemplate.php             # 推送模板
│   │   └── PushLog.php                  # 推送日志
│   ├── Providers/
│   │   └── NotifyServiceProvider.php    # 服务提供者
│   ├── PushProviders/                   # 推送服务商实现
│   │   ├── FcmProvider.php              # Firebase Cloud Messaging
│   │   ├── ApnsProvider.php             # Apple Push Notification
│   │   └── JpushProvider.php            # 极光推送
│   └── Services/
│       ├── NotifyService.php            # 通知服务
│       ├── PushService.php              # 推送服务
│       └── DeviceService.php            # 设备服务
├── config/
│   └── notify.php                       # 配置文件
├── database/
│   └── migrations/                      # 数据库迁移
├── routes/
│   ├── api.php                          # API 路由
│   └── admin.php                        # 后台路由
└── module.json                          # 模块配置
```

## 数据模型

### NotifyTemplate（通知模板）

**表名**: `notify_templates`

**字段说明**:

| 字段 | 类型 | 索引 | 说明 |
|------|------|------|------|
| id | bigint | PK | 主键 |
| code | string(64) | UNIQUE | 模板代码 |
| name | string(100) | - | 模板名称 |
| description | text | - | 描述 |
| channel | string(32) | INDEX | 渠道（sms/email/push/inbox） |
| subject | string(255) | - | 标题（邮件、推送使用） |
| content | text | - | 内容模板 |
| variables | json | - | 变量列表 |
| is_active | boolean | INDEX | 是否启用 |

**方法**:

- `render(array $data)` - 渲染内容（替换变量）
- `renderSubject(array $data)` - 渲染标题
- `scopeActive()` - 查询启用的模板
- `scopeOfChannel(string $channel)` - 按渠道查询

### Message（站内信）

**表名**: `notify_messages`

**字段说明**:

| 字段 | 类型 | 索引 | 说明 |
|------|------|------|------|
| id | bigint | PK | 主键 |
| user_id | bigint | INDEX | 用户 ID |
| type | string(32) | INDEX | 消息类型（system/order/activity） |
| title | string(255) | - | 标题 |
| content | text | - | 内容 |
| link | string(500) | - | 跳转链接 |
| extra | json | - | 额外数据 |
| is_read | boolean | INDEX | 是否已读 |
| read_at | timestamp | - | 阅读时间 |

**关联关系**:

- `belongsTo(Member::class, 'user_id')` - 所属用户

**方法**:

- `markAsRead()` - 标记已读
- `scopeUnread()` - 查询未读消息
- `scopeOfType(string $type)` - 按类型查询

### NotifyLog（通知日志）

**表名**: `notify_logs`

**字段说明**:

| 字段 | 类型 | 索引 | 说明 |
|------|------|------|------|
| id | bigint | PK | 主键 |
| user_id | bigint | INDEX | 用户 ID |
| channel | string(32) | INDEX | 渠道 |
| template_code | string(64) | INDEX | 模板代码 |
| target | string(255) | - | 目标（手机号/邮箱/设备ID） |
| subject | string(255) | - | 标题 |
| content | text | - | 内容 |
| variables | json | - | 变量数据 |
| status | string(32) | INDEX | 状态（pending/sent/failed） |
| error_message | text | - | 错误信息 |
| third_party_id | string(100) | - | 第三方返回 ID |
| sent_at | timestamp | INDEX | 发送时间 |

**方法**:

- `markAsSent(?string $thirdPartyId)` - 标记发送成功
- `markAsFailed(string $error)` - 标记发送失败

### Device（推送设备）

**表名**: `devices`

**字段说明**:

| 字段 | 类型 | 索引 | 说明 |
|------|------|------|------|
| id | bigint | PK | 主键 |
| user_id | bigint | INDEX | 用户 ID |
| user_type | string(100) | - | 用户类型 |
| push_token | string(500) | UNIQUE | 推送 Token |
| push_provider | string(32) | INDEX | 推送服务商（fcm/apns/jpush） |
| platform | string(32) | - | 平台（android/ios/web） |
| device_info | json | - | 设备信息 |
| is_active | boolean | INDEX | 是否激活 |
| dnd_start | time | - | 免打扰开始时间 |
| dnd_end | time | - | 免打扰结束时间 |

**方法**:

- `isDoNotDisturb()` - 是否在免打扰时间段
- `deactivate()` - 停用设备
- `setDoNotDisturb(string $start, string $end)` - 设置免打扰
- `scopeForUser($user)` - 查询用户设备
- `scopeActive()` - 查询激活的设备

### PushLog（推送日志）

**表名**: `push_logs`

**字段说明**:

| 字段 | 类型 | 索引 | 说明 |
|------|------|------|------|
| id | bigint | PK | 主键 |
| user_id | bigint | INDEX | 用户 ID |
| user_type | string(100) | - | 用户类型 |
| device_id | bigint | INDEX | 设备 ID |
| push_provider | string(32) | INDEX | 推送服务商 |
| message_type | string(32) | INDEX | 消息类型 |
| title | string(255) | - | 标题 |
| body | text | - | 内容 |
| data | json | - | 附加数据 |
| status | string(32) | INDEX | 状态（pending/sent/failed） |
| message_id | string(100) | - | 第三方消息 ID |
| error | text | - | 错误信息 |

**方法**:

- `markSent(string $messageId)` - 标记发送成功
- `markFailed(string $error)` - 标记发送失败

## 核心接口

### Notifiable 接口

用户模型需要实现此接口才能接收通知：

```php
interface Notifiable
{
    // 获取用户 ID
    public function getNotifiableId(): int;
    
    // 获取手机号（短信）
    public function getNotifiablePhone(): ?string;
    
    // 获取邮箱（邮件）
    public function getNotifiableEmail(): ?string;
    
    // 获取推送设备 ID
    public function getNotifiablePushId(): ?string;
    
    // 获取通知偏好
    public function getNotifyPreferences(): array;
}
```

### NotifyChannel 接口

所有通知渠道必须实现的接口：

```php
interface NotifyChannel
{
    // 获取渠道标识
    public function getChannelName(): string;
    
    // 发送通知
    public function send($notifiable, array $data): bool;
    
    // 批量发送
    public function sendBatch(array $notifiables, array $data): array;
}
```

### PushProvider 接口

推送服务商接口：

```php
interface PushProvider
{
    // 发送推送
    public function send(string $token, PushPayload $payload): PushResult;
    
    // 批量发送
    public function sendBatch(array $tokens, PushPayload $payload): array;
}
```

## 服务类

### NotifyService

**主要方法**:

```php
// 发送通知（使用模板）
public function send(
    Notifiable $notifiable,
    string $templateCode,
    array $data = [],
    ?array $channels = null
): array

// 发送站内信
public function sendInbox(
    int $userId,
    string $title,
    string $content,
    string $type = 'system',
    ?string $link = null,
    ?array $extra = null
): Message

// 批量发送站内信
public function sendInboxBatch(
    array $userIds,
    string $title,
    string $content,
    string $type = 'system'
): int

// 获取未读消息数
public function getUnreadCount(int $userId): int

// 获取消息列表
public function getMessages(int $userId, ?string $type = null, int $perPage = 20)

// 标记已读
public function markAsRead(int $userId, ?array $messageIds = null): int

// 删除消息
public function deleteMessages(int $userId, array $messageIds): int
```

### PushService

**主要方法**:

```php
// 发送给用户所有设备
public function sendToUser($user, PushPayload $payload, string $messageType = 'system'): array

// 发送给单个设备
public function sendToDevice(Device $device, PushPayload $payload, string $messageType = 'system'): PushLog

// 使用模板发送
public function sendWithTemplate($user, string $templateCode, array $data, string $messageType = 'system'): array

// 批量发送（异步）
public function sendBatch(array $users, PushPayload $payload, string $messageType = 'system'): void

// 获取推送服务商
public function getProvider(string $name): ?PushProvider
```

## API 端点

### 前台 API

```
GET    /api/messages                    - 获取消息列表
GET    /api/messages/unread-count       - 获取未读消息数
POST   /api/messages/{id}/read          - 标记消息已读
POST   /api/messages/read-all           - 标记所有消息已读
DELETE /api/messages                    - 删除消息

POST   /api/devices                     - 注册设备
PUT    /api/devices/{id}                - 更新设备
DELETE /api/devices/{id}                - 删除设备
```

### 后台 API

```
GET    /admin/notify/templates          - 模板列表
POST   /admin/notify/templates          - 创建模板
PUT    /admin/notify/templates/{id}     - 更新模板
DELETE /admin/notify/templates/{id}     - 删除模板

GET    /admin/notify/logs               - 通知日志
GET    /admin/push/logs                 - 推送日志
```

## 配置项

### 短信配置

```php
'sms' => [
    'default' => 'aliyun',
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
]
```

### 推送配置

```php
'push' => [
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
]
```

## 开发规范

### 添加新的通知渠道

1. **创建渠道类**:

```php
namespace Modules\Notify\Channels;

use Modules\Notify\Contracts\NotifyChannel;

class WechatChannel implements NotifyChannel
{
    public function getChannelName(): string
    {
        return 'wechat';
    }
    
    public function send($notifiable, array $data): bool
    {
        // 实现发送逻辑
        return true;
    }
    
    public function sendBatch(array $notifiables, array $data): array
    {
        // 实现批量发送
        return [];
    }
}
```

2. **注册渠道**:

在 `NotifyService::__construct()` 中添加：

```php
$this->channels['wechat'] = new WechatChannel();
```

### 添加新的推送服务商

1. **创建 Provider 类**:

```php
namespace Modules\Notify\PushProviders;

use Modules\Notify\Contracts\PushProvider;

class GetUIProvider implements PushProvider
{
    public function send(string $token, PushPayload $payload): PushResult
    {
        // 实现推送逻辑
    }
    
    public function sendBatch(array $tokens, PushPayload $payload): array
    {
        // 实现批量推送
    }
}
```

2. **注册 Provider**:

在 `PushService::__construct()` 中添加：

```php
if (config('notify.push.getui.enabled')) {
    $this->providers['getui'] = new GetUIProvider();
}
```

### 创建通知模板

```php
NotifyTemplate::create([
    'code' => 'order_shipped',
    'name' => '订单发货通知',
    'description' => '订单发货后通知用户',
    'channel' => 'inbox',
    'subject' => '您的订单已发货',
    'content' => '您的订单 {order_no} 已发货，快递单号：{tracking_no}',
    'variables' => ['order_no', 'tracking_no'],
    'is_active' => true,
]);
```

## 外部依赖配置

本模块支持外部依赖可配置化，便于独立部署和与不同系统对接。

### 配置文件

`config/notify.php`

### 可配置模型

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| models.user | Modules\Member\Models\Member | 用户模型 |

### 字段映射配置

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| fields.user.name | nickname | 用户名称字段 |
| fields.user.display | nickname | 用户显示名称字段 |

### 环境变量

| 变量名 | 说明 | 示例 |
|--------|------|------|
| NOTIFY_USER_MODEL | 自定义用户模型类 | App\Models\User |

### 可配置关联的模型

- `Message` - user() 关联通过 `config()` 配置，支持自定义用户模型

### 配置示例

**独立部署时自定义用户模型**：

```php
// config/notify.php
return [
    'models' => [
        'user' => App\Models\User::class,
    ],
    'fields' => [
        'user' => [
            'name' => 'name',      // 如果用户模型使用 name 字段
            'display' => 'name',
        ],
    ],
];
```

或通过环境变量：

```env
NOTIFY_USER_MODEL=App\Models\User
```

## 依赖关系

### 依赖的模块

- **Member**: 用户关联（软依赖，可配置）

### 被依赖的模块

- **Shop**: 订单通知
- **Member**: 用户消息
- **Content**: 内容通知
- 其他需要通知功能的模块

### 外部依赖

- 短信服务商 SDK:
  - `alibabacloud/client`: 阿里云短信
  - `qcloud/sms`: 腾讯云短信
- 推送服务 SDK:
  - `google/firebase-php`: Firebase Cloud Messaging
  - `jpush/jpush`: 极光推送

## 工作流程

### 通知发送流程

```
1. 调用 NotifyService::send()
   ↓
2. 查询通知模板
   ↓
3. 确定发送渠道（模板默认或指定）
   ↓
4. 检查用户通知偏好
   ↓
5. 获取目标地址（手机号/邮箱/设备ID）
   ↓
6. 创建通知日志（pending）
   ↓
7. 调用对应渠道发送
   ↓
8. 更新日志状态（sent/failed）
   ↓
9. 返回发送结果
```

### 推送发送流程

```
1. 调用 PushService::sendToUser()
   ↓
2. 查询用户所有激活设备
   ↓
3. 过滤免打扰设备
   ↓
4. 遍历设备发送推送
   ↓
5. 创建推送日志（pending）
   ↓
6. 调用推送服务商 API
   ↓
7. 处理返回结果
   ↓
8. 更新日志状态
   ↓
9. Token 无效时停用设备
```

## 测试要点

### 单元测试

- 模板渲染测试
- 渠道接口实现测试
- 用户偏好过滤测试
- 免打扰时间判断测试

### 集成测试

- 完整通知发送流程
- 批量发送测试
- 推送设备管理测试
- 消息已读/未读测试

### 边界测试

- 模板不存在处理
- 用户无通知目标处理
- 第三方服务失败处理
- 并发发送测试

## 性能优化

1. **异步处理**: 批量通知使用队列
2. **批量插入**: 批量站内信使用 `insert()`
3. **索引优化**: 关键查询字段添加索引
4. **缓存模板**: 常用模板缓存到内存
5. **限流控制**: 短信、邮件添加频率限制

## 安全考虑

1. **权限验证**: 用户只能查看自己的消息
2. **频率限制**: 防止短信轰炸
3. **内容过滤**: 防止恶意内容注入
4. **Token 安全**: 推送 Token 加密存储
5. **日志脱敏**: 敏感信息不记录完整内容

## 故障排查

### 通知未发送

1. 检查模板是否启用
2. 检查用户通知偏好
3. 检查目标地址是否有效
4. 查看 `notify_logs` 表错误信息
5. 检查第三方服务配置

### 推送未收到

1. 检查设备是否激活
2. 检查是否在免打扰时间
3. 检查推送 Token 是否有效
4. 查看 `push_logs` 表错误信息
5. 检查推送服务商配置

### 批量发送慢

1. 检查队列是否正常运行
2. 增加队列 worker 数量
3. 使用批量发送 API
4. 分批处理大量用户
