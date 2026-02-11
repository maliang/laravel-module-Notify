<?php

namespace Modules\Notify\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Lartrix\Http\Controllers\CrudController;
use Modules\Notify\Models\PushLog;

class PushLogController extends CrudController
{
    protected string $model = PushLog::class;
    
    protected array $searchable = [
        'title',
        'body',
        'user_type',
        'push_provider',
        'message_type',
        'status',
    ];
    
    protected array $filterable = [
        'push_provider',
        'message_type',
        'status',
        'created_at',
    ];
    
    protected array $sortable = [
        'id',
        'created_at',
        'sent_at',
        'delivered_at',
    ];
    
    /**
     * 只读模式，不允许创建、更新、删除
     */
    public function store(Request $request)
    {
        return response()->json([
            'success' => false,
            'message' => '推送日志为只读数据',
        ], 403);
    }
    
    public function update(Request $request, $id)
    {
        return response()->json([
            'success' => false,
            'message' => '推送日志为只读数据',
        ], 403);
    }
    
    public function destroy($id)
    {
        return response()->json([
            'success' => false,
            'message' => '推送日志为只读数据',
        ], 403);
    }
    
    /**
     * 获取推送统计数据
     * GET /api/admin/notify/push-stats
     */
    public function stats(Request $request): array
    {
        $startDate = $request->input('start_date', now()->subDays(7));
        $endDate = $request->input('end_date', now());
        
        $query = PushLog::whereBetween('created_at', [$startDate, $endDate]);
        
        $stats = [
            'total' => $query->count(),
            'by_status' => $query->groupBy('status')
                ->selectRaw('status, count(*) as count')
                ->pluck('count', 'status'),
            'by_provider' => $query->groupBy('push_provider')
                ->selectRaw('push_provider, count(*) as count')
                ->pluck('count', 'push_provider'),
            'by_message_type' => $query->groupBy('message_type')
                ->selectRaw('message_type, count(*) as count')
                ->pluck('count', 'message_type'),
            'success_rate' => $this->calculateSuccessRate($query),
        ];
        
        return [
            'success' => true,
            'data' => $stats,
        ];
    }
    
    /**
     * 计算成功率
     */
    private function calculateSuccessRate($query): float
    {
        $total = $query->count();
        
        if ($total === 0) {
            return 0.0;
        }
        
        $successful = $query->whereIn('status', [
            PushLog::STATUS_SENT,
            PushLog::STATUS_DELIVERED
        ])->count();
        
        return round(($successful / $total) * 100, 2);
    }
}
