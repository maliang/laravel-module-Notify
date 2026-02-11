<?php

namespace Modules\Notify\Contracts;

/**
 * 通知渠道接口
 */
interface NotifyChannel
{
    /**
     * 获取渠道标识
     */
    public function getChannelName(): string;

    /**
     * 发送通知
     *
     * @param mixed $notifiable 通知接收者
     * @param array $data 通知数据
     * @return bool
     */
    public function send($notifiable, array $data): bool;

    /**
     * 批量发送
     *
     * @param array $notifiables 接收者列表
     * @param array $data 通知数据
     * @return array 发送结果
     */
    public function sendBatch(array $notifiables, array $data): array;
}
