<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\CommonFacility;
use App\Models\Lot;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SitePlanFeedController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Property::query()
                ->whereHas('blocks.lots')
                ->orderBy('name')
                ->withMin('lots as starting_price', 'house_price')
                ->get(['id', 'name'])
                ->map(fn (Property $property): array => [
                    'id' => $property->id,
                    'name' => $property->name,
                    'starting_price' => (float) $property->starting_price,
                ])
                ->values(),
        ]);
    }

    public function show(Property $property): JsonResponse
    {
        $blocks = $property->blocks()
            ->with(['lots' => fn ($query) => $query->orderBy('lot_number')])
            ->orderBy('name')
            ->get();
        $facilities = $property->commonFacilities()
            ->orderBy('name')
            ->get();
        $blocksById = $blocks->keyBy('id');
        $lots = $blocks
            ->flatMap(fn (Block $block) => $block->lots)
            ->sortBy('lot_number')
            ->values();

        $sitePlans = collect($property->sitePlanPaths())
            ->values()
            ->map(function (string $path, int $index) use ($lots, $blocksById, $property): array {
                $markers = $lots
                    ->map(function (Lot $lot) use ($path, $blocksById, $property): ?array {
                        $position = $lot->site_plan_positions[$path] ?? null;

                        if (
                            ! is_array($position)
                            && $path === $property->site_plan_path
                            && is_array($lot->map_coordinates)
                        ) {
                            $position = $lot->map_coordinates;
                        }

                        if (! is_array($position)) {
                            return null;
                        }

                        $coordinates = array_intersect_key(
                            $position,
                            array_flip(['x', 'y', 'width', 'height']),
                        );

                        if (
                            count($coordinates) !== 4
                            || count(array_filter($coordinates, 'is_numeric')) !== 4
                        ) {
                            return null;
                        }

                        $x = (float) $coordinates['x'];
                        $y = (float) $coordinates['y'];
                        $width = (float) $coordinates['width'];
                        $height = (float) $coordinates['height'];

                        if (
                            $x < 0
                            || $y < 0
                            || $width <= 0
                            || $height <= 0
                            || $x + $width > 100
                            || $y + $height > 100
                        ) {
                            return null;
                        }

                        return [
                            'block_id' => $lot->block_id,
                            'lot_id' => $lot->id,
                            'block_name' => $blocksById[$lot->block_id]->name,
                            'lot_number' => $lot->lot_number,
                            'status' => $lot->status,
                            'x' => $x,
                            'y' => $y,
                            'width' => $width,
                            'height' => $height,
                        ];
                    })
                    ->filter()
                    ->values();

                return [
                    'key' => $path,
                    'label' => 'Siteplan '.($index + 1),
                    'url' => $property->sitePlanUrl($path),
                    'markers' => $markers,
                ];
            });

        return response()->json([
            'data' => [
                'property_id' => $property->id,
                'property_name' => $property->name,
                'blocks' => $blocks->map(fn (Block $block): array => [
                    'id' => $block->id,
                    'name' => $block->name,
                    'description' => $block->description,
                    'lots' => $block->lots->map(fn (Lot $lot): array => [
                        'id' => $lot->id,
                        'lot_number' => $lot->lot_number,
                        'status' => $lot->status,
                        'price' => (float) $lot->house_price,
                        'land_area' => $lot->land_area === null ? null : (float) $lot->land_area,
                        'building_area' => $lot->building_area === null ? null : (float) $lot->building_area,
                        'bedrooms' => $lot->bedrooms,
                        'bathrooms' => $lot->bathrooms,
                    ])->values(),
                ])->values(),
                'facilities' => $facilities->map(fn (CommonFacility $facility): array => [
                    'id' => $facility->id,
                    'name' => $facility->name,
                    'description' => $facility->description,
                    'budget' => (float) $facility->budget,
                    'realization' => (float) $facility->realization,
                    'progress' => $facility->progress,
                    'status' => $facility->status,
                    'status_label' => $facility->status_label,
                ])->values(),
                'siteplans' => $sitePlans,
            ],
        ]);
    }

    public function updateLot(Request $request, Property $property, Lot $lot): JsonResponse
    {
        abort_unless($property->lots()->whereKey($lot->id)->exists(), 404);

        $validated = $request->validate([
            'house_price' => ['required', 'numeric', 'min:0'],
            'land_area' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'building_area' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:255'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:255'],
        ]);

        $lot->update($validated);

        return response()->json([
            'data' => [
                'id' => $lot->id,
                'house_price' => (float) $lot->house_price,
                'land_area' => $lot->land_area === null ? null : (float) $lot->land_area,
                'building_area' => $lot->building_area === null ? null : (float) $lot->building_area,
                'bedrooms' => $lot->bedrooms,
                'bathrooms' => $lot->bathrooms,
            ],
        ]);
    }

    public function updateFacility(
        Request $request,
        Property $property,
        CommonFacility $facility,
    ): JsonResponse {
        abort_unless($property->commonFacilities()->whereKey($facility->id)->exists(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'budget' => ['required', 'numeric', 'min:0'],
        ]);

        $facility->update($validated);

        return response()->json([
            'data' => [
                'id' => $facility->id,
                'name' => $facility->name,
                'description' => $facility->description,
                'budget' => (float) $facility->budget,
            ],
        ]);
    }
}
