<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catatan audit satu perubahan status manual oleh admin.
 *
 * Append-only: tidak ada update/delete dari aplikasi. Satu baris = satu field
 * pada satu task, sehingga leg mana yang dikoreksi selalu bisa dilacak.
 */
class TaskAdjustment extends Model
{
    protected $fillable = [
        'task_type', 'task_id', 'field',
        'from_value', 'to_value', 'reason', 'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForTask($query, string $type, int $taskId)
    {
        return $query->where('task_type', $type)->where('task_id', $taskId);
    }
}
