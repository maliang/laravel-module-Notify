<?php

namespace Modules\Notify\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Notify\Services\PushService;
use Modules\Notify\Contracts\PushPayload;

class SendBatchPushJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    /**
     * 任务最大尝试次数
     */
    public int $tries = 3;
    
    /**
     * 任务超时时间（秒）
     */
    public int $timeout = 120;
    
    /**
     * 创建新的任务实例
     */
    public function __construct(
        private array $userIds,
        private string $userType,
        private array $payloadData,
        private string $messageType
    ) {}
    
    /**
     * 执行任务
     */
    public function handle(PushService $pushService): void
    {
        $payload = PushPayload::fromArray($this->payloadData);
        
        // 分批处理，每批 100 个用户
        $chunks = array_chunk($this->userIds, 100);
        
        foreach ($chunks as $chunk) {
            foreach ($chunk as $userId) {
                try {
                    $user = $this->userType::find($userId);
                    
                    if ($user) {
                        $pushService->sendToUser($user, $payload, $this->messageType);
                    }
                } catch (\Exception $e) {
                    // 记录错误但继续处理其他用户
                    \Log::error('Failed to send push notification', [
                        'user_id' => $userId,
                        'user_type' => $this->userType,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }
    
    /**
     * 任务失败时的处理
     */
    public function failed(\Throwable $exception): void
    {
        \Log::error('Batch push job failed', [
            'user_count' => count($this->userIds),
            'user_type' => $this->userType,
            'error' => $exception->getMessage(),
        ]);
    }
}
