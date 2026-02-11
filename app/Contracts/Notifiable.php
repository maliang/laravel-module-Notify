<?php

namespace Modules\Notify\Contracts;

/**
 * 可通知接口
 *
 * 任何需要发送通知的场景都可以实现此接口
 */
interface Notifiable
{
    /**
     * 获取通知接收者ID
     */
    public function getNotifiableId(): int;

    /**
     * 获取手机号（用于短信）
     */
    public function getNotifiablePhone(): ?string;

    /**
     * 获取邮箱（用于邮件）
     */
    public function getNotifiableEmail(): ?string;

    /**
     * 获取推送设备ID
     */
    public function getNotifiablePushId(): ?string;

    /**
     * 获取通知偏好设置
     *
     * @return array{sms: bool, email: bool, push: bool, inbox: bool}
     */
    public function getNotifyPreferences(): array;
}
