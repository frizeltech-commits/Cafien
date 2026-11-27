<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Reservation extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_NO_SHOW = 'no_show';

    /**
     * @var array<int, string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_CANCELLED,
        self::STATUS_COMPLETED,
        self::STATUS_NO_SHOW,
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'reservation_code',
        'reservation_date',
        'start_time',
        'end_time',
        'guest_count',
        'status',
        'expires_at',
        'notes',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'user_id' => 'integer',
        'reservation_date' => 'date:Y-m-d',
        'guest_count' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tables(): BelongsToMany
    {
        return $this->belongsToMany(CafeTable::class, 'reservation_tables', 'reservation_id', 'table_id')
            ->withTimestamps();
    }

    /**
     * Scope to reservations currently holding/blocking a table slot:
     * confirmed reservations, plus pending reservations that have not yet expired.
     */
    public function scopeBlockingSlot(Builder $query, ?CarbonInterface $now = null): Builder
    {
        $reference = $now ?? now();

        return $query->where(function (Builder $q) use ($reference) {
            $q->where('status', self::STATUS_CONFIRMED)
                ->orWhere(function (Builder $pending) use ($reference) {
                    $pending->where('status', self::STATUS_PENDING)
                        ->where(function (Builder $exp) use ($reference) {
                            $exp->whereNull('expires_at')
                                ->orWhere('expires_at', '>', $reference);
                        });
                });
        });
    }

    public function canBeCancelledByCustomer(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED], true);
    }
}
