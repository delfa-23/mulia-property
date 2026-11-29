<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConstructionProgressPhoto extends Model
{
    use HasFactory;

    public const PUBLIC_PHOTO_DISK = 'report-photos';

    public const PUBLIC_PHOTO_DIRECTORY = 'images/construction-progress-photos';

    protected $fillable = [
        'lot_id',
        'photo_path',
        'progress_percentage',
        'captured_at',
        'captured_by',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'progress_percentage' => 'decimal:2',
            'captured_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function capturedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captured_by');
    }

    public static function isPublicPhotoPath(?string $path): bool
    {
        return is_string($path) && str_starts_with($path, self::PUBLIC_PHOTO_DIRECTORY.'/');
    }

    public function photoUrl(Property $property, Block $block, Lot $lot): string
    {
        if (self::isPublicPhotoPath($this->photo_path)) {
            return asset($this->photo_path);
        }

        return route('pembangunan.progress.photos.show', [$property, $block, $lot, $this]);
    }
}
