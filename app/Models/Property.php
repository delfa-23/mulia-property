<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Property extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'description',
        'site_plan_path',
        'site_plan_images',
        'ignored_detection_boxes',
    ];

    protected function casts(): array
    {
        return [
            'site_plan_images' => 'array',
            'ignored_detection_boxes' => 'array',
        ];
    }

    /**
     * @return list<string>
     */
    public function sitePlanPaths(): array
    {
        return array_values(array_unique(array_filter([
            $this->site_plan_path,
            ...(is_array($this->site_plan_images) ? $this->site_plan_images : []),
        ], fn (mixed $path): bool => is_string($path) && $path !== '')));
    }

    public function sitePlanUrl(?string $path = null): ?string
    {
        $path ??= $this->site_plan_path;

        if (! is_string($path) || $path === '') {
            return null;
        }

        if (Storage::disk('site-plans')->exists($path)) {
            return Storage::disk('site-plans')->url($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        return Storage::disk('site-plans')->url($path);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class);
    }

    public function lots()
    {
        return $this->hasManyThrough(
            Lot::class,
            Block::class
        );
    }

    public function sitePlanAreas(): HasMany
    {
        return $this->hasMany(SitePlanArea::class);
    }

    public function commonFacilities(): HasMany
    {
        return $this->hasMany(CommonFacility::class);
    }

    public function pemberkasanDocuments(): HasMany
    {
        return $this->hasMany(PemberkasanDocument::class);
    }

    public function incomeTransactions(): HasMany
    {
        return $this->hasMany(IncomeTransaction::class);
    }

    public function expenseTransactions(): HasMany
    {
        return $this->hasMany(ExpenseTransaction::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function constructionStages(): HasMany
    {
        return $this->hasMany(ConstructionStage::class);
    }

    public function bookingPaymentSchedules(): HasMany
    {
        return $this->hasMany(BookingPaymentSchedule::class)->orderBy('sort_order')->orderBy('id');
    }
}
