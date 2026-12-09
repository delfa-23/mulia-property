<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lot;
use App\Models\Property;
use App\Models\SitePlanArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class PropertySitePlanController extends Controller
{
    public function update(Request $request, Property $property): RedirectResponse
    {
        $existingPaths = $property->sitePlanPaths();
        $validated = $request->validate([
            'site_plan_images' => ['nullable', 'array', 'max:12'],
            'site_plan_images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'remove_site_plan_images' => ['nullable', 'array', 'max:12'],
            'remove_site_plan_images.*' => ['required', 'string', Rule::in($existingPaths)],
        ]);
        $uploads = $validated['site_plan_images'] ?? [];
        $removedPaths = $validated['remove_site_plan_images'] ?? [];

        if ($uploads === [] && $removedPaths === []) {
            return back()->withErrors([
                'site_plan_images' => 'Pilih gambar siteplan untuk ditambahkan atau gambar yang ingin dihapus.',
            ]);
        }

        $storedPaths = [];

        try {
            foreach ($uploads as $image) {
                if (! $image instanceof UploadedFile) {
                    continue;
                }

                $path = $image->store('', 'site-plans');

                if ($path === false) {
                    throw new RuntimeException('Gambar siteplan gagal disimpan.');
                }

                $storedPaths[] = $path;
            }

            $sitePlanPaths = array_values(array_unique([
                ...array_diff($existingPaths, $removedPaths),
                ...$storedPaths,
            ]));
            $primaryPlanChanged = ($existingPaths[0] ?? null) !== ($sitePlanPaths[0] ?? null);

            DB::transaction(function () use (
                $property,
                $sitePlanPaths,
                $removedPaths,
                $primaryPlanChanged,
            ): void {
                $property->update([
                    'site_plan_path' => $sitePlanPaths[0] ?? null,
                    'site_plan_images' => $sitePlanPaths,
                ]);

                if ($removedPaths !== []) {
                    SitePlanArea::query()
                        ->where('property_id', $property->id)
                        ->whereIn('site_plan_path', $removedPaths)
                        ->delete();
                }

                if ($removedPaths === [] && ! $primaryPlanChanged) {
                    return;
                }

                $property->lots()->with('block')->get()->each(function (Lot $lot) use (
                    $removedPaths,
                    $sitePlanPaths,
                    $primaryPlanChanged,
                ): void {
                    $positions = $lot->site_plan_positions ?? [];
                    $positions = array_diff_key($positions, array_flip($removedPaths));
                    $primaryPath = $sitePlanPaths[0] ?? null;

                    if ($primaryPlanChanged) {
                        $lot->map_coordinates = $primaryPath !== null
                            ? ($positions[$primaryPath] ?? null)
                            : null;
                    }

                    $lot->site_plan_positions = $positions === [] ? null : $positions;
                    $lot->save();
                });
            });
        } catch (Throwable $exception) {
            $this->deleteStoredImages($storedPaths);

            throw $exception;
        }

        $this->deleteStoredImages($removedPaths);

        return to_route('admin.properties.edit', $property)
            ->with('success', 'Daftar siteplan berhasil diperbarui.');
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function deleteStoredImages(array $paths): void
    {
        $disk = Storage::disk('site-plans');

        foreach (array_unique($paths) as $path) {
            if ($disk->exists($path) && ! $disk->delete($path)) {
                throw new RuntimeException("Gambar siteplan gagal dihapus: {$path}");
            }
        }
    }
}
