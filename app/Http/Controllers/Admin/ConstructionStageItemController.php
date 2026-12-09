<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConstructionStage;
use App\Models\ConstructionStageItem;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConstructionStageItemController extends Controller
{
    public function store(
        Request $request,
        Property $property,
        ConstructionStage $constructionStage,
    ): RedirectResponse {
        abort_unless($constructionStage->property_id === $property->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'order' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('construction_stage_items', 'order')
                    ->where('construction_stage_id', $constructionStage->id),
            ],
            'weight' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($constructionStage, $validated): void {
            $lockedStage = $this->lockStage($constructionStage);
            $this->validateTotalWeight($lockedStage, (float) $validated['weight'], creating: true);
            $lockedStage->items()->create($validated);
        });

        return back()->with('success', 'Rincian pekerjaan berhasil ditambahkan.');
    }

    public function update(
        Request $request,
        Property $property,
        ConstructionStage $constructionStage,
        ConstructionStageItem $constructionStageItem,
    ): RedirectResponse {
        abort_unless($constructionStage->property_id === $property->id, 404);
        abort_unless($constructionStageItem->construction_stage_id === $constructionStage->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'order' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('construction_stage_items', 'order')
                    ->where('construction_stage_id', $constructionStage->id)
                    ->ignore($constructionStageItem),
            ],
            'weight' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($constructionStage, $constructionStageItem, $validated): void {
            $lockedStage = $this->lockStage($constructionStage);
            $this->validateTotalWeight(
                $lockedStage,
                (float) $validated['weight'],
                $constructionStageItem,
            );
            $constructionStageItem->update($validated);
        });

        return back()->with('success', 'Rincian pekerjaan berhasil diperbarui.');
    }

    public function destroy(
        Property $property,
        ConstructionStage $constructionStage,
        ConstructionStageItem $constructionStageItem,
    ): RedirectResponse {
        abort_unless($constructionStage->property_id === $property->id, 404);
        abort_unless($constructionStageItem->construction_stage_id === $constructionStage->id, 404);

        DB::transaction(function () use ($constructionStage, $constructionStageItem): void {
            $this->lockStage($constructionStage);
            $constructionStageItem->delete();

            foreach ($constructionStage->items()->get() as $index => $item) {
                $itemOrder = $index + 1;

                if ((int) $item->order !== $itemOrder) {
                    $item->update(['order' => $itemOrder]);
                }
            }

        });

        return back()->with('success', 'Rincian pekerjaan berhasil dihapus.');
    }

    private function lockStage(ConstructionStage $constructionStage): ConstructionStage
    {
        return ConstructionStage::query()
            ->whereKey($constructionStage->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function validateTotalWeight(
        ConstructionStage $constructionStage,
        float $weight,
        ?ConstructionStageItem $except = null,
        bool $creating = false,
    ): void {
        $existingWeight = $constructionStage->items()
            ->when($except !== null, fn ($query) => $query->where('id', '!=', $except->id))
            ->sum('weight');
        $groupWeight = round((float) $constructionStage->max_progress, 2);
        $currentWeight = round((float) $existingWeight, 2);
        $requestedWeight = round($currentWeight + $weight, 2);

        if (
            $requestedWeight > $groupWeight
            || ($creating && $currentWeight >= $groupWeight)
        ) {
            throw ValidationException::withMessages([
                'weight' => 'Jumlah bobot rincian tidak boleh melebihi bobot kelompok dan tidak dapat ditambah jika bobot kelompok sudah terpenuhi.',
            ]);
        }
    }
}
