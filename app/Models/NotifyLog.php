<?php

namespace Modules\Notify\Models;

use Illuminate\Database\Eloquent\Model;

class NotifyLog extends Model
{
    protected $table = 'notify_logs';

    protected $fillable = [
        'user_id',
        'channel',
        'template_code',
        'target',
        'subject',
        'content',
        'variables',
        'status',
        'error_message',
        'third_party_id',
        'sent_at',
    ];

    protected $casts = [
        'variables' => 'array',
        'sent_at' => 'datetime',
    ];

    public function markAsSent(?string $thirdPartyId = null): void
    {
        $this->update([
            'status' => 'sent',
            'third_party_id' => $thirdPartyId,
            'sent_at' => now(),
        ]);
    }

    public function markAsFailed(string $error): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $error,
        ]);
    }
}
