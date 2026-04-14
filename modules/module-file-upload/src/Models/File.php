<?php

namespace Modules\File\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents an uploaded file record.
 *
 * @property int         $id
 * @property string      $path
 * @property string      $url
 * @property string      $mime
 * @property int         $size
 * @property string      $original_name
 * @property array       $meta
 * @property int|null    $uploaded_by
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class File extends Model
{
    protected $table = 'files';

    protected $fillable = [
        'path',
        'url',
        'mime',
        'size',
        'original_name',
        'meta',
        'uploaded_by',
    ];

    protected $casts = [
        'meta' => 'array',
        'size' => 'integer',
    ];
}
