<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OccupancyCurrent extends Model
{
    protected $table = 'occupancy_current';

    public const STATUS_OCCUPIED = 'occupied';
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_UNKNOWN = 'unknown';

    public const STATUSES = [
        self::STATUS_OCCUPIED,
        self::STATUS_AVAILABLE,
        self::STATUS_UNKNOWN,
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'table_id',
        'camera_id',
        'status',
        'confidence',
        'detected_at',
        'source_timestamp',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'confidence' => 'decimal:4',
        'detected_at' => 'datetime',
        'source_timestamp' => 'datetime',
    ];

    public function table(): BelongsTo
    {
        return $this->belongsTo(CafeTable::class, 'table_id');
    }

    public function camera(): BelongsTo
    {
        return $this->belongsTo(Camera::class, 'camera_id');
    }
}
