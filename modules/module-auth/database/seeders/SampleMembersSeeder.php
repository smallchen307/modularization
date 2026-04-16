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
            User::firstOrCreate(
                ['email' => $m['email']],
                ['name' => $m['name'], 'password' => Hash::make('member1234')],
            );
        }
    }
}
