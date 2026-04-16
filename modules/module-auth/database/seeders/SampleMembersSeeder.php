<?php

namespace Modules\Auth\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SampleMembersSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => '王小明', 'email' => 'member1@example.com'],
            ['name' => '林美華', 'email' => 'member2@example.com'],
            ['name' => '陳大偉', 'email' => 'member3@example.com'],
        ] as $m) {
            // User 有 SoftDeletes + unique email。withTrashed 找不到再建，
            // 否則重跑會撞 UNIQUE。
            $existing = User::withTrashed()->where('email', $m['email'])->first();
            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                continue;
            }
            User::create([
                'name' => $m['name'],
                'email' => $m['email'],
                'password' => Hash::make('member1234'),
            ]);
        }
    }
}
