<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 通知模板表
        Schema::create('notify_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique()->comment('模板代码');
            $table->string('name')->comment('模板名称');
            $table->string('description')->nullable();
            $table->enum('channel', ['sms', 'email', 'push', 'inbox'])->comment('通知渠道');
            $table->string('subject')->nullable()->comment('标题(邮件/推送)');
            $table->text('content')->comment('内容模板');
            $table->json('variables')->nullable()->comment('变量说明');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['channel', 'is_active']);
        });

        // 站内信表
        Schema::create('notify_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('type', 32)->default('system')->comment('类型: system, order, activity, etc');
            $table->string('title');
            $table->text('content');
            $table->string('link')->nullable()->comment('跳转链接');
            $table->json('extra')->nullable()->comment('扩展数据');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_read', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        // 通知发送记录表
        Schema::create('notify_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->enum('channel', ['sms', 'email', 'push', 'inbox']);
            $table->string('template_code', 64)->nullable();
            $table->string('target')->comment('目标: 手机号/邮箱/设备ID/用户ID');
            $table->string('subject')->nullable();
            $table->text('content');
            $table->json('variables')->nullable();
            $table->enum('status', ['pending', 'sent', 'failed'])->default('pending');
            $table->string('error_message')->nullable();
            $table->string('third_party_id')->nullable()->comment('第三方消息ID');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'channel', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        // 用户通知设置表
        Schema::create('notify_user_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->boolean('sms_enabled')->default(true);
            $table->boolean('email_enabled')->default(true);
            $table->boolean('push_enabled')->default(true);
            $table->boolean('inbox_enabled')->default(true);
            $table->json('subscriptions')->nullable()->comment('订阅的通知类型');
            $table->string('push_device_id')->nullable();
            $table->string('push_platform', 16)->nullable()->comment('ios/android');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notify_user_settings');
        Schema::dropIfExists('notify_logs');
        Schema::dropIfExists('notify_messages');
        Schema::dropIfExists('notify_templates');
    }
};
