<?php

namespace Modules\Notify\Contracts;

interface PushProvider
{
    /**
     * 获取提供商名称
     */
    public function getName(): string;
    
    /**
     * 发送单条推送
     * 
     * @param string $token 设备推送 token
     * @param PushPayload $payload 推送内容
     * @return PushResult 推送结果
     */
    public function send(string $token, PushPayload $payload): PushResult;
    
    /**
     * 批量发送推送
     * 
     * @param array $tokens 设备推送 token 列表
     * @param PushPayload $payload 推送内容
     * @return array<PushResult> 推送结果列表
     */
    public function sendBatch(array $tokens, PushPayload $payload): array;
    
    /**
     * 验证 token 是否有效
     * 
     * @param string $token 设备推送 token
     * @return bool
     */
    public function validateToken(string $token): bool;
}
