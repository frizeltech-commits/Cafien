<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CafeTable extends Model
{
    use HasFactory;

    protected $table = 'tables';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_MAINTENANCE = 'maintenance';

    /**
     * @var array<int, string>
     */
    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_MAINTENANCE,
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'table_number',
        'capacity',
        'location',
        'operational_status',
        'description',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'capacity' => 'integer',
    ];

    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(Reservation::class, 'reservation_tables', 'table_id', 'reservation_id')
            ->withTimestamps();
    }

    public function regions(): HasMany
    {
        return $this->hasMany(TableRegion::class, 'table_id');
    }

    public function occupancyCurrent(): HasOne
    {
        return $this->hasOne(OccupancyCurrent::class, 'table_id');
    }

    public function occupancyLogs(): HasMany
    {
        return $this->hasMany(OccupancyLog::class, 'table_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('operational_status', self::STATUS_ACTIVE);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('table_number');
    }
}
