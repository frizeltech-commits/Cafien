<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Camera extends Model
{
    use HasFactory;

    public const SOURCE_VIDEO_FILE = 'video_file';
    public const SOURCE_RTSP = 'rtsp';

    public const SOURCE_TYPES = [
        self::SOURCE_VIDEO_FILE,
        self::SOURCE_RTSP,
    ];

    public const STATUS_ONLINE = 'online';
    public const STATUS_OFFLINE = 'offline';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_ERROR = 'error';

    public const STATUSES = [
        self::STATUS_ONLINE,
        self::STATUS_OFFLINE,
        self::STATUS_PROCESSING,
        self::STATUS_ERROR,
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'source_type',
        'source_path',
        'preview_image_path',
        'frame_width',
        'frame_height',
        'status',
        'is_active',
        'last_processed_at',
        'last_error',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'frame_width' => 'integer',
        'frame_height' => 'integer',
        'is_active' => 'boolean',
        'last_processed_at' => 'datetime',
    ];

    public function regions(): HasMany
    {
        return $this->hasMany(TableRegion::class, 'camera_id');
    }

    public function activeRegions(): HasMany
    {
        return $this->hasMany(TableRegion::class, 'camera_id')->where('is_active', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function hasPreviewImage(): bool
    {
        return is_string($this->preview_image_path)
            && $this->preview_image_path !== ''
            && Storage::disk('local')->exists($this->preview_image_path);
    }

    /**
     * Mask embedded credentials in RTSP URLs before rendering to admin UI.
     */
    public function maskedSourcePath(): string
    {
        $path = (string) $this->source_path;

        if ($this->source_type === self::SOURCE_RTSP && str_contains($path, '@')) {
            return (string) preg_replace('#^(rtsp[s]?://)([^/@]+)@#i', '$1***:***@', $path);
        }

        return $path;
    }
}
