<?php

namespace Modules\Crud\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Crud\Models\Customer;

class CustomersSampleSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['name' => '王大明', 'phone' => '0912-345-678', 'email' => 'daming@example.com', 'status' => 'active', 'note' => 'VIP 客戶'],
            ['name' => '林美華', 'phone' => '0923-456-789', 'email' => 'meihua@example.com', 'status' => 'active', 'note' => '長期合作夥伴'],
            ['name' => '陳志強', 'phone' => '0934-567-890', 'email' => 'zhiqiang@example.com', 'status' => 'active'],
            ['name' => '張雅婷', 'phone' => '0945-678-901', 'email' => 'yating@example.com', 'status' => 'inactive', 'note' => '已暫停合作'],
            ['name' => '李建宏', 'phone' => '0956-789-012', 'email' => 'jianhong@example.com', 'status' => 'active'],
        ];

        foreach ($customers as $c) {
            Customer::firstOrCreate(
                ['email' => $c['email']],
                $c,
            );
        }
    }
}
