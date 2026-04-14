<?php

namespace Modules\Auth\Actions;

use App\Core\EventBus;
use App\Models\User;

class UpdateProfile
{
    /**
     * @param  array{name?:string, phone?:string}  $input
     */
    public function handle(User $user, array $input): User
    {
        $user->fill(array_filter([
            'name' => $input['name'] ?? null,
            'phone_raw' => $input['phone'] ?? null,
        ], fn ($v) => $v !== null));
        $user->save();

        EventBus::emit('user.profile_updated', [
            'user_id' => $user->id,
        ]);

        return $user;
    }
}
