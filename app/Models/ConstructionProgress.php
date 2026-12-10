<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConstructionProgress extends Model
{
    use HasFactory;

    protected $fillable = [
        'lot_id',
        'stage_id',
        'progress',
        'realization',
        'details_tracked',
        'updated_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'progress' => 'decimal:2',
            'realization' => 'decimal:2',
            'details_tracked' => 'boolean',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(
            ConstructionStage::class,
            'stage_id'
        );
    }

    public function stageItems(): BelongsToMany
    {
        return $this->belongsToMany(
            ConstructionStageItem::class,
            'construction_progress_stage_items',
            'construction_progress_id',
            'construction_stage_item_id'
        )->orderBy('construction_stage_items.order');
    }

    public function weightedProgressPercentage(): float
    {
        return (float) $this->progress * (float) ($this->stage?->max_progress ?? 0) / 100;
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'updated_by'
        );
    }

    public function histories(): HasMany
    {
        return $this->hasMany(
            ConstructionProgressHistory::class,
            'construction_progress_id'
        )->latest();
    }
}
