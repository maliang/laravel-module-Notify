<?php

namespace Modules\Notify\Models;

use Illuminate\Database\Eloquent\Model;

class PushTemplate extends Model
{
    protected $table = 'notify_push_templates';
    
    protected $fillable = [
        'code',
        'name',
        'title_template',
        'body_template',
        'category',
        'default_data',
        'is_active',
    ];
    
    protected $casts = [
        'default_data' => 'array',
        'is_active' => 'boolean',
    ];
    
    /**
     * 渲染模板
     * 
     * @param array $data 模板变量数据
     * @return array ['title' => string, 'body' => string]
     */
    public function render(array $data): array
    {
        // 合并默认数据
        $mergedData = array_merge($this->default_data ?? [], $data);
        
        $title = $this->renderString($this->title_template, $mergedData);
        $body = $this->renderString($this->body_template, $mergedData);
        
        return [
            'title' => $title,
            'body' => $body,
        ];
    }
    
    /**
     * 渲染字符串模板
     * 支持 {{variable}} 语法
     */
    private function renderString(string $template, array $data): string
    {
        return preg_replace_callback('/\{\{(\w+)\}\}/', function ($matches) use ($data) {
            return $data[$matches[1]] ?? '';
        }, $template);
    }
    
    /**
     * 作用域：仅活跃模板
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
    
    /**
     * 作用域：按分类筛选
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }
}
