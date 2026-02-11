<?php

namespace Modules\Notify\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Lartrix\Http\Controllers\CrudController;
use Modules\Notify\Models\PushTemplate;

class PushTemplateController extends CrudController
{
    protected string $model = PushTemplate::class;
    
    protected array $searchable = [
        'code',
        'name',
        'category',
    ];
    
    protected array $filterable = [
        'category',
        'is_active',
    ];
    
    protected array $sortable = [
        'id',
        'code',
        'name',
        'created_at',
    ];
    
    /**
     * 验证规则
     */
    protected function validationRules(Request $request, $id = null): array
    {
        $codeRule = $id 
            ? 'required|string|max:64|unique:notify_push_templates,code,' . $id
            : 'required|string|max:64|unique:notify_push_templates,code';
        
        return [
            'code' => $codeRule,
            'name' => 'required|string|max:64',
            'title_template' => 'required|string|max:128',
            'body_template' => 'required|string',
            'category' => 'nullable|string|max:32',
            'default_data' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ];
    }
    
    /**
     * 创建模板
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->validationRules($request));
        
        $template = PushTemplate::create($validated);
        
        return response()->json([
            'success' => true,
            'message' => '推送模板创建成功',
            'data' => $template,
        ]);
    }
    
    /**
     * 更新模板
     */
    public function update(Request $request, $id)
    {
        $template = PushTemplate::findOrFail($id);
        
        $validated = $request->validate($this->validationRules($request, $id));
        
        $template->update($validated);
        
        return response()->json([
            'success' => true,
            'message' => '推送模板更新成功',
            'data' => $template,
        ]);
    }
    
    /**
     * 删除模板
     */
    public function destroy($id)
    {
        $template = PushTemplate::findOrFail($id);
        $template->delete();
        
        return response()->json([
            'success' => true,
            'message' => '推送模板删除成功',
        ]);
    }
    
    /**
     * 预览模板渲染结果
     * POST /api/admin/notify/push-templates/{id}/preview
     */
    public function preview(Request $request, $id): array
    {
        $template = PushTemplate::findOrFail($id);
        
        $validated = $request->validate([
            'data' => 'required|array',
        ]);
        
        $rendered = $template->render($validated['data']);
        
        return [
            'success' => true,
            'data' => $rendered,
        ];
    }
}
