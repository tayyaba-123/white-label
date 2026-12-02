<?php

namespace App\Models;

use App\Enums\ImportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A CSV upload processed by App\Jobs\ImportContacts.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $original_name
 * @property string $path
 * @property ImportStatus $status
 * @property int $total_rows
 * @property int $imported_rows
 * @property int $skipped_rows
 * @property list<array{row: int, reason: string, data: array}>|null $errors
 * @property string|null $failure_reason
 */
class ContactImport extends Model
{
    protected $fillable = [
        'user_id', 'original_name', 'path', 'status', 'total_rows', 'imported_rows', 'skipped_rows',
        'errors', 'failure_reason', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ImportStatus::class,
            'errors' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
