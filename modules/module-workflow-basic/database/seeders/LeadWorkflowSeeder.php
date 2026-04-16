<?php

namespace Modules\Workflow\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

/**
 * WorkflowRegistry 目前靠 ServiceProvider 的 register 呼叫註冊，沒 DB
 * 表。此 seeder 只印一則 log，說明 lead-intake 的狀態機 (received →
 * processing → done) 應該在 app 的 AppServiceProvider 或模組的 boot 時
 * 註冊。Sprint C 會補前端頁 + 移到正式註冊位置。
 */
class LeadWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        Log::info('LeadWorkflowSeeder: lead-intake workflow (received → processing → done) '
            .'is registered at runtime; no DB fixture needed. Sprint C will formalize.');
    }
}
