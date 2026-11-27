<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TableRegion extends Model
{
    use HasFactory;

    public const MIN_POINTS = 3;
    public const MAX_POINTS = 20;
    public const MIN_NORMALIZED_AREA = 0.0005;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'camera_id',
        'table_id',
        'polygon_points',
        'label',
        'is_active',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'polygon_points' => 'array',
        'is_active' => 'boolean',
    ];

    public function camera(): BelongsTo
    {
        return $this->belongsTo(Camera::class, 'camera_id');
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(CafeTable::class, 'table_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Normalize polygon points to rounded 0..1 coordinates.
     *
     * @param  array<int, array{x: float|int|string, y: float|int|string}>  $points
     * @return array<int, array{x: float, y: float}>
     */
    public static function normalizePoints(array $points): array
    {
        return array_values(array_map(static function (array $point): array {
            $x = max(0.0, min(1.0, (float) $point['x']));
            $y = max(0.0, min(1.0, (float) $point['y']));

            return [
                'x' => round($x, 4),
                'y' => round($y, 4),
            ];
        }, $points));
    }

    /**
     * Compute unsigned area of a normalized polygon using the Shoelace formula.
     *
     * @param  array<int, array{x: float, y: float}>  $points
     */
    public static function computePolygonArea(array $points): float
    {
        $count = count($points);
        if ($count < self::MIN_POINTS) {
            return 0.0;
        }

        $sum = 0.0;
        for ($i = 0; $i < $count; $i++) {
            $next = ($i + 1) % $count;
            $sum += ($points[$i]['x'] * $points[$next]['y']) - ($points[$next]['x'] * $points[$i]['y']);
        }

        return abs($sum) / 2.0;
    }
}
