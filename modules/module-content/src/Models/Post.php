<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int         $id
 * @property string      $title
 * @property string      $slug
 * @property string|null $excerpt
 * @property string      $body
 * @property int|null    $cover_image_file_id
 * @property int|null    $category_id
 * @property string      $status  draft|published|archived
 * @property \Carbon\Carbon|null $published_at
 * @property int|null    $author_id
 * @property bool        $is_featured
 * @property int         $sort
 * @property string      $locale
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class Post extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT     = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED  = 'archived';

    protected $table = 'posts';

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'cover_image_file_id',
        'category_id',
        'status',
        'published_at',
        'author_id',
        'is_featured',
        'sort',
        'locale',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured'  => 'boolean',
        'sort'         => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
