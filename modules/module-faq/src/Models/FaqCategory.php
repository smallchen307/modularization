<?php

namespace Modules\Faq\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int         $id
 * @property string      $slug
 * @property string      $name
 * @property string|null $description
 * @property int         $sort
 * @property bool        $is_active
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class FaqCategory extends Model
{
    protected $table = 'faq_categories';

    protected $fillable = [
        'slug',
        'name',
        'description',
        'sort',
        'is_active',
    ];

    protected $casts = [
        'sort'      => 'integer',
        'is_active' => 'boolean',
    ];

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class, 'category_id');
    }
}
