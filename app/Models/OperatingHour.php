<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OperatingHour extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'day_of_week',
        'day_name',
        'open_time',
        'close_time',
        'is_closed',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'day_of_week' => 'integer',
        'is_closed' => 'boolean',
    ];

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('day_of_week');
    }

    public function formattedRange(): string
    {
        if ($this->is_closed || ! $this->open_time || ! $this->close_time) {
            return 'Closed';
        }

        return substr($this->open_time, 0, 5).' – '.substr($this->close_time, 0, 5);
    }
}
