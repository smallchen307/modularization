<?php

namespace Modules\Auth\Actions;

use App\Core\EventBus;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RegisterUser
{
    /**
     * @param  array{name:string, email:string, password:string, phone?:string}  $input
     */
    public function handle(array $input): User
    {
        /** @var User $user */
        $user = User::create([
            'name' => $input['name'],
            'email' => strtolower($input['email']),
            'password' => Hash::make($input['password']),
            'phone_raw' => $input['phone'] ?? null,
            'is_active' => true,
        ]);

        EventBus::emit('user.registered', [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        return $user;
    }
}
