<?php

namespace Modules\Import\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int         $id
 * @property string      $resource_key
 * @property string|null $file_path
 * @property string      $status           pending|processing|completed|failed
 * @property int         $total_rows
 * @property int         $success_rows
 * @property int         $failed_rows
 * @property array|null  $errors           [{row_index, error_message, raw}]
 * @property int|null    $imported_by
 * @property \Carbon\Carbon|null $started_at
 * @property \Carbon\Carbon|null $completed_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class ImportJob extends Model
{
    protected $table = 'import_jobs';

    protected $fillable = [
        'resource_key',
        'file_path',
        'status',
        'total_rows',
        'success_rows',
        'failed_rows',
        'errors',
        'imported_by',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'errors'       => 'array',
        'total_rows'   => 'integer',
        'success_rows' => 'integer',
        'failed_rows'  => 'integer',
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function importer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'imported_by');
    }
}
