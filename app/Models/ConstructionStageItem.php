<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConstructionStageItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'order',
        'weight',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
        ];
    }

    public function constructionStage(): BelongsTo
    {
        return $this->belongsTo(ConstructionStage::class);
    }
}
