<?php

namespace App\Http\Controllers\Pembangunan;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\ConstructionProgressPhoto;
use App\Models\Lot;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ConstructionProgressPhotoController extends Controller
{
    public function archive(Property $property, Block $block, Lot $lot): View
    {
        $this->assertLotScope($property, $block, $lot);

        $photos = $lot->constructionProgressPhotos()
            ->with('capturedBy')
            ->whereNotNull('archived_at')
            ->paginate(12);

        return view(
            'pembangunan.progress.photos.archive',
            compact('property', 'block', 'lot', 'photos')
        );
    }

    public function store(
        Request $request,
        Property $property,
        Block $block,
        Lot $lot
    ): RedirectResponse {
        $this->assertLotScope($property, $block, $lot);

        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $photoPath = $validated['photo']->store(
            ConstructionProgressPhoto::PUBLIC_PHOTO_DIRECTORY,
            ConstructionProgressPhoto::PUBLIC_PHOTO_DISK
        );
        abort_unless(is_string($photoPath), 500, 'Foto progress gagal disimpan.');

        try {
            DB::transaction(function () use ($lot, $request, $photoPath): void {
                $lockedLot = Lot::query()
                    ->lockForUpdate()
                    ->findOrFail($lot->id);
                $lockedLot->load('constructionProgresses.stage');

                $lockedLot->constructionProgressPhotos()
                    ->whereNull('archived_at')
                    ->update(['archived_at' => now()]);

                $lockedLot->constructionProgressPhotos()->create([
                    'photo_path' => $photoPath,
                    'progress_percentage' => $lockedLot->constructionProgressPercentage(),
                    'captured_at' => now(),
                    'captured_by' => $request->user()->id,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK)->delete($photoPath);

            throw $exception;
        }

        return redirect()
            ->route('pembangunan.progress.show', [$property, $block, $lot])
            ->with('success', 'Foto progress berhasil disimpan.');
    }

    public function show(
        Property $property,
        Block $block,
        Lot $lot,
        ConstructionProgressPhoto $photo
    ): RedirectResponse {
        $this->assertLotScope($property, $block, $lot);
        abort_unless($photo->lot_id === $lot->id, 404);

        if (ConstructionProgressPhoto::isPublicPhotoPath($photo->photo_path)) {
            $disk = Storage::disk(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK);
            abort_unless($disk->exists($photo->photo_path), 404);

            return redirect()->away(asset($photo->photo_path));
        }

        $localDisk = Storage::disk('local');
        abort_unless($localDisk->exists($photo->photo_path), 404);

        $publicPath = ConstructionProgressPhoto::PUBLIC_PHOTO_DIRECTORY.'/'.basename($photo->photo_path);
        Storage::disk(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK)->put(
            $publicPath,
            $localDisk->get($photo->photo_path),
        );
        $photo->update(['photo_path' => $publicPath]);

        return redirect()->away(asset($publicPath));
    }

    public function destroy(
        Property $property,
        Block $block,
        Lot $lot,
        ConstructionProgressPhoto $photo
    ): RedirectResponse {
        $this->assertLotScope($property, $block, $lot);
        abort_unless($photo->lot_id === $lot->id, 404);

        $wasArchived = $photo->archived_at !== null;
        $disk = Storage::disk(
            ConstructionProgressPhoto::isPublicPhotoPath($photo->photo_path)
                ? ConstructionProgressPhoto::PUBLIC_PHOTO_DISK
                : 'local'
        );

        if ($disk->exists($photo->photo_path) && ! $disk->delete($photo->photo_path)) {
            throw new RuntimeException('Foto progress gagal dihapus dari penyimpanan.');
        }

        if (! $photo->delete()) {
            throw new RuntimeException('Data foto progress gagal dihapus.');
        }

        $route = $wasArchived
            ? 'pembangunan.progress.photos.archive'
            : 'pembangunan.progress.show';

        return redirect()
            ->route($route, [$property, $block, $lot])
            ->with('success', 'Foto progress berhasil dihapus.');
    }

    private function assertLotScope(Property $property, Block $block, Lot $lot): void
    {
        abort_unless(
            $block->property_id === $property->id &&
                $lot->block_id === $block->id,
            404
        );
    }
}
