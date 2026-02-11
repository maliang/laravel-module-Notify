<?php

return [
    'name' => 'Notify',

    /*
    |--------------------------------------------------------------------------
    | 短信配置
    |--------------------------------------------------------------------------
    */
    'sms' => [
        'default' => env('SMS_DRIVER', 'aliyun'),
        'drivers' => [
            'aliyun' => [
                'access_key' => env('ALIYUN_SMS_ACCESS_KEY'),
                'secret_key' => env('ALIYUN_SMS_SECRET_KEY'),
                'sign_name' => env('ALIYUN_SMS_SIGN_NAME'),
            ],
            'tencent' => [
                'secret_id' => env('TENCENT_SMS_SECRET_ID'),
                'secret_key' => env('TENCENT_SMS_SECRET_KEY'),
                'app_id' => env('TENCENT_SMS_APP_ID'),
                'sign_name' => env('TENCENT_SMS_SIGN_NAME'),
            ],
        ],
        'templates' => [
            'verify_code' => env('SMS_TEMPLATE_VERIFY_CODE'),
            'order_paid' => env('SMS_TEMPLATE_ORDER_PAID'),
            'order_shipped' => env('SMS_TEMPLATE_ORDER_SHIPPED'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 邮件配置 (使用 Laravel 默认邮件配置)
    |--------------------------------------------------------------------------
    */
    'email' => [
        'from_address' => env('MAIL_FROM_ADDRESS'),
        'from_name' => env('MAIL_FROM_NAME'),
    ],

    /*
    |--------------------------------------------------------------------------
    | 推送配置
    |--------------------------------------------------------------------------
    */
    'push' => [
        'default' => env('PUSH_DEFAULT_PROVIDER', 'fcm'),
        
        'fcm' => [
            'enabled' => env('FCM_ENABLED', false),
            'server_key' => env('FCM_SERVER_KEY'),
            'project_id' => env('FCM_PROJECT_ID'),
            'credentials_path' => env('FCM_CREDENTIALS_PATH'),
        ],
        
        'apns' => [
            'enabled' => env('APNS_ENABLED', false),
            'team_id' => env('APNS_TEAM_ID'),
            'key_id' => env('APNS_KEY_ID'),
            'private_key' => env('APNS_PRIVATE_KEY'),
            'bundle_id' => env('APNS_BUNDLE_ID'),
            'sandbox' => env('APNS_SANDBOX', false),
        ],
        
        'jpush' => [
            'enabled' => env('JPUSH_ENABLED', false),
            'app_key' => env('JPUSH_APP_KEY'),
            'master_secret' => env('JPUSH_MASTER_SECRET'),
            'sandbox' => env('JPUSH_SANDBOX', false),
        ],
        
        'options' => [
            'ttl' => 86400,              // 消息有效期 (秒)
            'priority' => 'high',        // 推送优先级
            'retry_times' => 3,          // 重试次数
            'batch_size' => 500,         // 批量发送大小
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 站内信配置
    |--------------------------------------------------------------------------
    */
    'inbox' => [
        'max_per_user' => 1000, // 每用户最大消息数
        'auto_delete_days' => 90, // 自动删除天数
    ],
];
