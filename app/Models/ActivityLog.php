<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'description',
        'target_type',
        'target_id',
        'ip_address',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        string $action,
        string $description,
        ?string $targetType = null,
        ?int $targetId = null,
        ?int $userId = null
    ): void {
        static::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => mb_strimwidth($action, 0, 100, '...'),
            'description' => mb_strimwidth($description, 0, 500, '...'),
            'target_type' => $targetType ? mb_strimwidth($targetType, 0, 100, '...') : null,
            'target_id' => $targetId,
            'ip_address' => request()?->ip(),
        ]);
    }
}
