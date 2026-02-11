<?php

namespace Modules\Notify\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class Uninstall extends Command
{
    protected $signature = 'notify:uninstall {--force : 强制执行}';
    protected $description = '卸载 Notify 模块';

    protected array $tables = [
        'push_tokens',
        'notify_user_settings',
        'notify_logs',
        'notify_messages',
        'notify_templates',
    ];

    public function handle(): int
    {
        $this->warn('Uninstalling Notify module...');

        if (!$this->option('force') && !$this->confirm('This will delete all notify data. Continue?')) {
            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
                $this->line("  Dropped: {$table}");
            }
        }
        Schema::enableForeignKeyConstraints();

        $this->info('Notify module uninstalled successfully!');
        return self::SUCCESS;
    }
}
