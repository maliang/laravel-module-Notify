# Notify 模块 - Claude 开发指令

## 工作流偏好

### 代码修改流程

1. **先读后写**: 修改代码前必须先用 Read 工具读取文件
2. **理解业务**: 查看 Service、Channel、Model 理解通知流程
3. **检查接口**: 确认 Notifiable、NotifyChannel 接口实现
4. **测试验证**: 每个渠道修改后必须测试发送流程

### 新增功能流程

1. **查看现有渠道**: 参考 SmsChannel、EmailChannel 的实现
2. **遵循接口**: 严格实现 NotifyChannel 接口
3. **配置外置**: 服务商配置放入 config 文件
4. **日志记录**: 所有发送必须记录日志

### 测试流程

1. **单元测试**: 新增渠道必须编写单元测试
2. **集成测试**: 测试完整的通知发送流程
3. **边界测试**: 测试用户偏好、目标地址为空等情况

## 特定约束

### 通知发送约束

- ❌ **禁止跳过用户偏好**: 必须检查 `getNotifyPreferences()`
- ❌ **禁止跳过日志记录**: 所有发送必须记录到 `notify_logs`
- ❌ **禁止同步批量发送**: 批量通知必须使用队列
- ✅ **使用模板系统**: 优先使用模板而非硬编码内容
- ✅ **记录完整信息**: 日志包含目标、内容、状态、错误信息

### 推送约束

- ❌ **禁止忽略免打扰**: 必须检查 `isDoNotDisturb()`
- ❌ **禁止保留无效 Token**: Token 无效时必须停用设备
- ❌ **禁止暴露敏感信息**: 推送内容不包含密码、Token 等
- ✅ **设备管理**: 支持多设备、平台识别
- ✅ **失败重试**: 推送失败记录日志，支持重试

### 安全约束

- ❌ **禁止跨用户操作**: 用户只能操作自己的消息
- ❌ **禁止无限制发送**: 短信、邮件必须有频率限制
- ❌ **禁止注入攻击**: 模板变量必须转义
- ✅ **权限验证**: 所有 API 必须验证用户身份
- ✅ **内容审核**: 敏感内容过滤

### 性能约束

- ❌ **禁止同步大量发送**: 超过 10 个用户必须使用队列
- ❌ **禁止 N+1 查询**: 批量操作使用 `whereIn()` 或 `insert()`
- ✅ **使用索引**: 查询字段添加数据库索引
- ✅ **缓存模板**: 常用模板缓存到 Redis

## 代码风格

### 命名规范

```php
// 渠道类命名: {Name}Channel
class SmsChannel implements NotifyChannel {}
class WechatChannel implements NotifyChannel {}

// 推送服务商命名: {Name}Provider
class FcmProvider implements PushProvider {}
class ApnsProvider implements PushProvider {}

// 服务方法命名: 动词开头
public function send() {}
public function sendBatch() {}
public function markAsRead() {}

// 配置键命名: 小写下划线
'default_channel' => 'inbox',
'sms_driver' => 'aliyun',
'push_provider' => 'fcm',

// 数据库字段: 小写下划线
'user_id', 'template_code', 'is_read', 'sent_at'
```

### 返回格式规范

```php
// 渠道发送方法返回布尔值
public function send($notifiable, array $data): bool
{
    // 成功返回 true，失败返回 false
    return true;
}

// 批量发送返回结果数组
public function sendBatch(array $notifiables, array $data): array
{
    return [true, false, true];  // 每个用户的发送结果
}

// Service 方法返回模型或数组
public function sendInbox(...): Message
{
    return Message::create([...]);
}

public function send(...): array
{
    return [
        'sms' => true,
        'inbox' => true,
    ];
}
```

### 异常处理规范

```php
// 模板不存在抛出异常
if (!$template) {
    throw new \Exception("通知模板不存在: {$templateCode}");
}

// 渠道发送失败捕获异常并记录日志
try {
    $result = $channelInstance->send($notifiable, $data);
    if ($result) {
        $log->markAsSent();
    }
} catch (\Exception $e) {
    $log->markAsFailed($e->getMessage());
    return false;
}

// 推送失败处理 Token 无效
if ($result->errorCode === 'INVALID_TOKEN') {
    $device->deactivate();
}
```

### 注释规范

```php
/**
 * 发送通知
 *
 * @param Notifiable $notifiable 接收者
 * @param string $templateCode 模板代码
 * @param array $data 模板变量
 * @param array|null $channels 指定渠道，null 则使用模板默认渠道
 * @return array 各渠道发送结果 ['sms' => true, 'inbox' => true]
 * @throws \Exception 模板不存在
 */
public function send(
    Notifiable $notifiable,
    string $templateCode,
    array $data = [],
    ?array $channels = null
): array {
    // ...
}
```

## 常用命令

### 开发命令

```bash
# 启用模块
php artisan module:enable Notify

# 运行迁移
php artisan module:migrate Notify

# 回滚迁移
php artisan module:migrate-rollback Notify

# 生成模型
php artisan module:make-model Message Notify

# 生成控制器
php artisan module:make-controller DeviceController Notify

# 生成任务
php artisan module:make-job SendBatchPushJob Notify

# 生成监听器
php artisan module:make-listener SendOrderNotification Notify
```

### 测试命令

```bash
# 运行模块测试
php artisan test --filter=Notify

# 测试特定类
php artisan test Modules/Notify/Tests/Unit/NotifyServiceTest.php

# 测试覆盖率
php artisan test --coverage --filter=Notify
```

### 队列命令

```bash
# 启动队列 worker
php artisan queue:work

# 查看队列任务
php artisan queue:monitor

# 清空失败任务
php artisan queue:flush

# 重试失败任务
php artisan queue:retry all
```

### 调试命令

```bash
# 查看路由
php artisan route:list --path=messages

# 测试通知发送
php artisan tinker
>>> $user = \Modules\Member\Models\Member::find(1);
>>> $notify = app(\Modules\Notify\Services\NotifyService::class);
>>> $notify->send($user, 'order_paid', ['order_no' => 'TEST001', 'amount' => '99.00']);

# 查看日志
tail -f storage/logs/laravel.log

# 查看队列日志
tail -f storage/logs/queue.log
```

## 常见任务

### 添加新的通知渠道

```bash
# 1. 创建渠道类
# Modules/Notify/app/Channels/WechatChannel.php

# 2. 实现 NotifyChannel 接口

# 3. 在 NotifyService::__construct() 中注册

# 4. 添加配置到 config/notify.php

# 5. 编写测试

# 6. 更新文档
```

### 创建通知模板

```php
use Modules\Notify\Models\NotifyTemplate;

NotifyTemplate::create([
    'code' => 'order_shipped',
    'name' => '订单发货通知',
    'description' => '订单发货后通知用户',
    'channel' => 'inbox',
    'subject' => '您的订单已发货',
    'content' => '您的订单 {order_no} 已发货，快递单号：{tracking_no}，预计 {days} 天送达。',
    'variables' => ['order_no', 'tracking_no', 'days'],
    'is_active' => true,
]);
```

### 添加事件监听器

```php
// 在 EventServiceProvider 中注册
protected $listen = [
    OrderPaid::class => [
        SendOrderPaidNotification::class,
    ],
];

// 创建监听器
namespace Modules\Notify\Listeners;

class SendOrderPaidNotification
{
    public function handle(OrderPaid $event)
    {
        $notify = app(NotifyService::class);
        $notify->send($event->order->user, 'order_paid', [
            'order_no' => $event->order->order_no,
            'amount' => $event->order->amount,
        ]);
    }
}
```

### 实现频率限制

```php
use Illuminate\Support\Facades\RateLimiter;

// 在发送前检查频率
$key = 'notify:sms:' . $phone;
if (RateLimiter::tooManyAttempts($key, 5)) {
    throw new \Exception('发送过于频繁，请稍后再试');
}

// 发送成功后记录
RateLimiter::hit($key, 60);  // 60 秒内最多 5 次
```

### 批量发送优化

```php
// 使用队列批量发送
use Modules\Notify\Jobs\SendBatchNotificationJob;

$userIds = [1, 2, 3, 4, 5, ...];  // 大量用户
$chunks = array_chunk($userIds, 100);  // 分批处理

foreach ($chunks as $chunk) {
    SendBatchNotificationJob::dispatch($chunk, $templateCode, $data);
}
```

### 推送设备管理

```php
// 注册设备
$device = Device::create([
    'user_id' => $user->id,
    'user_type' => get_class($user),
    'push_token' => $request->input('push_token'),
    'push_provider' => 'fcm',
    'platform' => 'android',
    'device_info' => [
        'model' => $request->input('model'),
        'os_version' => $request->input('os_version'),
    ],
    'is_active' => true,
]);

// 更新 Token
$device->update(['push_token' => $newToken]);

// 设置免打扰
$device->update([
    'dnd_start' => '22:00:00',
    'dnd_end' => '08:00:00',
]);

// 停用设备
$device->update(['is_active' => false]);
```

## 故障排查清单

### 通知未发送

```bash
# 1. 检查模板是否存在且启用
php artisan tinker
>>> \Modules\Notify\Models\NotifyTemplate::where('code', 'order_paid')->first();

# 2. 检查用户通知偏好
>>> $user->getNotifyPreferences();

# 3. 检查目标地址
>>> $user->getNotifiablePhone();
>>> $user->getNotifiableEmail();

# 4. 查看日志
SELECT * FROM notify_logs WHERE user_id = 1 ORDER BY created_at DESC LIMIT 10;

# 5. 检查第三方服务配置
php artisan config:show notify.sms
```

### 推送未收到

```bash
# 1. 检查设备是否激活
SELECT * FROM devices WHERE user_id = 1 AND is_active = 1;

# 2. 检查免打扰时间
SELECT dnd_start, dnd_end FROM devices WHERE id = 1;

# 3. 检查推送日志
SELECT * FROM push_logs WHERE user_id = 1 ORDER BY created_at DESC LIMIT 10;

# 4. 测试推送服务商连接
php artisan tinker
>>> $push = app(\Modules\Notify\Services\PushService::class);
>>> $provider = $push->getProvider('fcm');
>>> $provider->send('test_token', new PushPayload('Test', 'Test message'));

# 5. 查看错误日志
grep "push" storage/logs/laravel.log | tail -20
```

### 队列任务未执行

```bash
# 1. 检查队列 worker 是否运行
ps aux | grep "queue:work"

# 2. 启动队列 worker
php artisan queue:work --queue=default

# 3. 查看失败任务
php artisan queue:failed

# 4. 重试失败任务
php artisan queue:retry all

# 5. 查看队列状态
php artisan queue:monitor
```

### 站内信未读数不准确

```bash
# 1. 重新统计未读数
php artisan tinker
>>> $userId = 1;
>>> $count = \Modules\Notify\Models\Message::where('user_id', $userId)->where('is_read', false)->count();

# 2. 检查是否有未更新的消息
SELECT * FROM notify_messages WHERE user_id = 1 AND is_read = 0;

# 3. 批量标记已读
UPDATE notify_messages SET is_read = 1, read_at = NOW() WHERE user_id = 1 AND is_read = 0;
```

## 注意事项

1. **不要自动提交代码**: 等待用户明确要求时再提交
2. **不要修改核心接口**: Notifiable、NotifyChannel 接口变更影响所有实现
3. **不要删除配置项**: 可以添加新配置，但不要删除现有配置
4. **不要跳过测试**: 渠道相关修改必须经过测试
5. **不要暴露敏感信息**: API Key、Secret 使用环境变量
6. **不要忽略用户偏好**: 必须尊重用户的通知设置
7. **不要阻塞请求**: 批量发送使用队列异步处理
8. **不要忽略错误**: 发送失败必须记录日志并返回明确错误

## 开发检查清单

### 新增通知渠道

- [ ] 实现 NotifyChannel 接口的所有方法
- [ ] 添加渠道配置到 config 文件
- [ ] 在 NotifyService 中注册渠道
- [ ] 编写单元测试
- [ ] 测试发送成功和失败场景
- [ ] 更新 README.md 和 AGENTS.md
- [ ] 添加环境变量示例

### 新增推送服务商

- [ ] 实现 PushProvider 接口
- [ ] 添加服务商配置
- [ ] 在 PushService 中注册
- [ ] 处理 Token 无效场景
- [ ] 编写单元测试
- [ ] 测试批量发送
- [ ] 更新文档

### 修改通知逻辑

- [ ] 读取现有代码理解流程
- [ ] 确认修改不影响现有功能
- [ ] 更新相关日志记录
- [ ] 测试各种渠道
- [ ] 测试用户偏好过滤
- [ ] 更新文档

### 添加新功能

- [ ] 查看类似功能的实现
- [ ] 保持代码风格一致
- [ ] 添加必要的配置项
- [ ] 编写测试用例
- [ ] 更新 API 文档
- [ ] 考虑向后兼容性
- [ ] 添加事件监听器（如需要）
