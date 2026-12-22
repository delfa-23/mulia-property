<?php

namespace App\Http\Controllers;

use App\Models\Lot;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SitePlanCoordinatesController extends Controller
{
    public function updateIgnoredCandidates(Request $request, Property $property): JsonResponse
    {
        $sitePlanPaths = $property->sitePlanPaths();
        $ignoredCandidatesInput = $request->input('ignored_candidates');
        if (is_string($ignoredCandidatesInput)) {
            $request->merge([
                'ignored_candidates' => json_decode($ignoredCandidatesInput, true),
            ]);
        }

        $validated = $request->validate([
            'site_plan_image_key' => ['required', 'string', Rule::in($sitePlanPaths)],
            'ignored_candidates' => ['required', 'array'],
            'ignored_candidates.*.x' => ['required', 'numeric', 'between:0,100'],
            'ignored_candidates.*.y' => ['required', 'numeric', 'between:0,100'],
            'ignored_candidates.*.width' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'ignored_candidates.*.height' => ['required', 'numeric', 'gt:0', 'lte:100'],
        ]);

        $ignoredCandidates = collect($validated['ignored_candidates'])
            ->map(static fn (array $candidate): array => [
                'x' => (float) $candidate['x'],
                'y' => (float) $candidate['y'],
                'width' => (float) $candidate['width'],
                'height' => (float) $candidate['height'],
            ])
            ->unique(fn (array $candidate): string => implode(':', [
                number_format($candidate['x'], 2, '.', ''),
                number_format($candidate['y'], 2, '.', ''),
                number_format($candidate['width'], 2, '.', ''),
                number_format($candidate['height'], 2, '.', ''),
            ]))
            ->values()
            ->all();

        $ignoredDetectionBoxes = $property->ignored_detection_boxes ?? [];
        $ignoredDetectionBoxes[$validated['site_plan_image_key']] = $ignoredCandidates;
        $property->update(['ignored_detection_boxes' => $ignoredDetectionBoxes]);

        return response()->json([
            'message' => 'Kotak siteplan yang dihapus berhasil disimpan.',
            'ignored_candidates' => $ignoredCandidates,
        ]);
    }

    public function update(Request $request, Property $property, Lot $lot): JsonResponse|RedirectResponse
    {
        abort_unless($lot->block()->where('property_id', $property->id)->exists(), 404);
        $sitePlanPaths = $property->sitePlanPaths();
        abort_unless($sitePlanPaths !== [], 422, 'Unggah gambar siteplan sebelum memetakan area.');

        $validated = $request->validate([
            'coordinates.x' => ['required', 'numeric', 'between:0,100'],
            'coordinates.y' => ['required', 'numeric', 'between:0,100'],
            'coordinates.width' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'coordinates.height' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'site_plan_image_key' => ['nullable', 'string', Rule::in($sitePlanPaths)],
        ]);
        $sitePlanImageKey = $validated['site_plan_image_key'] ?? $property->site_plan_path;

        abort_unless(is_string($sitePlanImageKey) && in_array($sitePlanImageKey, $sitePlanPaths, true), 422);

        $coordinates = array_map(
            static fn (string|int|float $coordinate): float => (float) $coordinate,
            $validated['coordinates'],
        );

        if (
            $coordinates['x'] + $coordinates['width'] > 100 ||
            $coordinates['y'] + $coordinates['height'] > 100
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Area kavling harus berada di dalam batas gambar denah.',
                    'errors' => [
                        'coordinates' => ['Area kavling harus berada di dalam batas gambar denah.'],
                    ],
                ], 422);
            }

            return back()
                ->withErrors(['coordinates' => 'Area kavling harus berada di dalam batas gambar denah.'])
                ->withInput();
        }

        $sitePlanPositions = $lot->site_plan_positions ?? [];
        $sitePlanPositions[$sitePlanImageKey] = $coordinates;
        $lot->update([
            'site_plan_positions' => $sitePlanPositions,
            ...($sitePlanImageKey === $property->site_plan_path
                ? ['map_coordinates' => $coordinates]
                : []),
        ]);
        $message = 'Posisi kavling berhasil disimpan.';

        if ($request->expectsJson()) {
            $block = $lot->block;
            $lots = $property->lots()->get();
            $mappedLotCount = $lots->filter(fn (Lot $candidate): bool => isset(
                $candidate->site_plan_positions[$sitePlanImageKey],
            ) || (
                $sitePlanImageKey === $property->site_plan_path
                && is_array($candidate->map_coordinates)
            ))->count();
            $totalLotCount = $lots->count();

            return response()->json([
                'message' => $message,
                'mapped_lot_count' => $mappedLotCount,
                'total_lot_count' => $totalLotCount,
                'mapped_block_count' => $block->lots()->get()->filter(fn (Lot $candidate): bool => isset(
                    $candidate->site_plan_positions[$sitePlanImageKey],
                ) || (
                    $sitePlanImageKey === $property->site_plan_path
                    && is_array($candidate->map_coordinates)
                ))->count(),
                'lot' => [
                    'id' => $lot->id,
                    'block_id' => $block->id,
                    'label' => $block->name.'/'.$lot->lot_number,
                    'coordinates' => $coordinates,
                    'site_plan_image_key' => $sitePlanImageKey,
                ],
            ]);
        }

        $nextLot = $property->lots()
            ->orderBy('lot_number')
            ->get()
            ->first(fn (Lot $candidate): bool => ! isset($candidate->site_plan_positions[$sitePlanImageKey])
                && ! (
                    $sitePlanImageKey === $property->site_plan_path
                    && is_array($candidate->map_coordinates)
                ));
        $routeParameters = ['property' => $property];

        if ($nextLot !== null) {
            $routeParameters['lot_id'] = $nextLot->id;
        }

        $redirectUrl = $request->routeIs('admin.*')
            ? route('admin.properties.edit', $sitePlanImageKey === $property->site_plan_path
                ? $routeParameters
                : [...$routeParameters, 'site_plan_image' => $sitePlanImageKey]).'#site-plan-editor'
            : route('site-plans.index', ['property_id' => $property->id]);

        return redirect($redirectUrl)->with(
            'success',
            $nextLot === null
                ? 'Semua posisi kavling berhasil ditandai.'
                : $message.' Lanjutkan ke kavling '.$nextLot->lot_number.'.',
        );
    }
}
