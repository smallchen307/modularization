<?php

namespace Modules\Booking\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Provider extends Model
{
    protected $fillable = ['user_id', 'name', 'avatar_file_id', 'bio', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'provider_services');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ProviderSchedule::class);
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(ProviderHoliday::class);
    }
}
