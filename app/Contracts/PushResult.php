<?php

namespace Modules\Notify\Contracts;

class PushResult
{
    public function __construct(
        public bool $success,
        public ?string $messageId = null,
        public ?string $error = null,
        public ?string $errorCode = null
    ) {}
    
    /**
     * 创建成功结果
     */
    public static function success(string $messageId): self
    {
        return new self(
            success: true,
            messageId: $messageId
        );
    }
    
    /**
     * 创建失败结果
     */
    public static function failure(string $error, ?string $code = null): self
    {
        return new self(
            success: false,
            error: $error,
            errorCode: $code
        );
    }
}
