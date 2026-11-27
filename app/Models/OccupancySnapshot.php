<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OccupancySnapshot extends Model
{
    protected $table = 'occupancy_snapshots';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'camera_id',
        'recorded_at',
        'total_active_tables',
        'occupied_tables',
        'available_tables',
        'unknown_tables',
        'occupancy_percentage',
        'crowd_level',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'recorded_at' => 'datetime',
        'total_active_tables' => 'integer',
        'occupied_tables' => 'integer',
        'available_tables' => 'integer',
        'unknown_tables' => 'integer',
        'occupancy_percentage' => 'decimal:2',
    ];

    public function camera(): BelongsTo
    {
        return $this->belongsTo(Camera::class, 'camera_id');
    }
}
