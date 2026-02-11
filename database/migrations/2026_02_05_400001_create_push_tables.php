<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 用户设备表
        Schema::create('notify_devices', function (Blueprint $table) {
            $table->id();
            $table->string('user_type', 128);
            $table->unsignedBigInteger('user_id');
            $table->string('device_id', 128);          // 设备唯一标识
            $table->string('device_type', 16);         // ios, android, web
            $table->string('device_name', 64)->nullable(); // 设备名称
            $table->string('push_provider', 32);       // fcm, apns, jpush
            $table->string('push_token', 512);         // 推送 token
            $table->string('app_version', 32)->nullable();
            $table->string('os_version', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_active_at')->nullable();
            $table->json('settings')->nullable();      // 推送设置 (免打扰等)
            $table->timestamps();
            
            $table->unique(['user_type', 'user_id', 'device_id'], 'notify_devices_user_device_unique');
            $table->index(['push_provider', 'is_active']);
            $table->index('push_token');
        });

        // 推送日志表
        Schema::create('notify_push_logs', function (Blueprint $table) {
            $table->id();
            $table->string('user_type', 128)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->string('push_provider', 32);
            $table->string('message_type', 32);        // message, friend_request, group_invite, system
            $table->string('title', 128)->nullable();
            $table->text('body')->nullable();
            $table->json('data')->nullable();          // 附加数据
            $table->string('status', 16);              // pending, sent, delivered, failed
            $table->string('provider_message_id', 128)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            
            $table->index(['user_type', 'user_id']);
            $table->index(['status', 'created_at']);
            $table->index('provider_message_id');
        });

        // 推送模板表
        Schema::create('notify_push_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();      // 模板代码
            $table->string('name', 64);                // 模板名称
            $table->string('title_template', 128);     // 标题模板
            $table->text('body_template');             // 内容模板
            $table->string('category', 32)->nullable(); // 分类
            $table->json('default_data')->nullable();  // 默认数据
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notify_push_templates');
        Schema::dropIfExists('notify_push_logs');
        Schema::dropIfExists('notify_devices');
    }
};
