<?php

namespace Modules\Faq\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int         $id
 * @property int|null    $category_id
 * @property string      $question
 * @property string      $answer
 * @property bool        $is_active
 * @property int         $sort
 * @property string      $locale
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Faq extends Model
{
    protected $table = 'faqs';

    protected $fillable = [
        'category_id',
        'question',
        'answer',
        'is_active',
        'sort',
        'locale',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort'      => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(FaqCategory::class, 'category_id');
    }
}
