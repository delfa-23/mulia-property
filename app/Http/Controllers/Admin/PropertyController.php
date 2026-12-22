<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConstructionStage;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $routePrefix = 'admin.properties';
        $properties = Property::query()
            ->withCount([
                'blocks',
                'blocks as lots_count' => function ($query) {
                    $query->join('lots', 'blocks.id', '=', 'lots.block_id');
                },
            ])
            ->when($request->filled('property_id'), function ($query) use ($request) {
                $query->whereKey($request->integer('property_id'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->search.'%');
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $propertyOptions = Property::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.properties.index', compact(
            'properties',
            'propertyOptions',
            'routePrefix'
        ));
    }

    public function constructionStages(): View
    {
        $properties = Property::query()
            ->with(['constructionStages' => fn ($query) => $query->with('items')->orderBy('order')])
            ->orderBy('name')
            ->get();

        return view('pembangunan.construction-stages.index', [
            'properties' => $properties,
            'canManageStages' => true,
        ]);
    }

    public function create(): View
    {
        return view('admin.properties.create', [
            'routePrefix' => 'admin.properties',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'site_plan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $sitePlan = $validated['site_plan'] ?? null;
        unset($validated['site_plan']);

        if ($sitePlan !== null) {
            $sitePlanPath = $this->storeSitePlan($sitePlan);
            $validated['site_plan_path'] = $sitePlanPath;
            $validated['site_plan_images'] = [$sitePlanPath];
        }

        $property = Property::create($validated);

        return redirect()
            ->route('admin.properties.index')
            ->with('success', 'Property berhasil dibuat.');
    }

    public function edit(Request $request, Property $property): View
    {
        $lots = $property->lots()
            ->with('block')
            ->orderBy('lot_number')
            ->get();
        $sitePlanPaths = $property->sitePlanPaths();
        $requestedSitePlanPath = $request->query('site_plan_image');
        $selectedSitePlanPath = is_string($requestedSitePlanPath)
            && in_array($requestedSitePlanPath, $sitePlanPaths, true)
            ? $requestedSitePlanPath
            : ($sitePlanPaths[0] ?? null);
        $mappedLots = $lots->filter(fn ($lot): bool => $selectedSitePlanPath !== null
            && (
                is_array($lot->site_plan_positions[$selectedSitePlanPath] ?? null)
                || (
                    $selectedSitePlanPath === $property->site_plan_path
                    && is_array($lot->map_coordinates)
                )
            ));
        $mappedLotCount = $mappedLots->count();
        $blocks = $property->blocks()->withCount('lots')->orderBy('name')->get();
        $mappedLotCountsByBlock = $mappedLots->countBy('block_id');
        $hasLots = $lots->isNotEmpty()
            && $blocks->isNotEmpty()
            && $blocks->every(fn ($block) => $block->lots_count > 0);
        $incompleteBlocks = $blocks
            ->where('lots_count', 0)
            ->pluck('name');

        return view('admin.properties.edit', [
            'property' => $property,
            'blocks' => $blocks,
            'lots' => $lots,
            'mappedLotCount' => $mappedLotCount,
            'mappedLotCountsByBlock' => $mappedLotCountsByBlock,
            'incompleteBlocks' => $incompleteBlocks,
            'hasSitePlan' => $sitePlanPaths !== [],
            'sitePlanImages' => array_map(
                fn (string $path): array => ['path' => $path, 'url' => $property->sitePlanUrl($path)],
                $sitePlanPaths,
            ),
            'selectedSitePlanPath' => $selectedSitePlanPath,
            'ignoredDetectionBoxes' => $selectedSitePlanPath === null
                ? []
                : ($property->ignored_detection_boxes[$selectedSitePlanPath] ?? []),
            'hasLots' => $hasLots,
            'allLotsMapped' => $hasLots && $mappedLotCount === $lots->count(),
            'coordinateRoute' => 'admin.properties.lots.map-coordinates.update',
            'manageLotsUrl' => route('admin.properties.blocks.index', $property),
            'routePrefix' => 'admin.properties',
        ]);
    }

    public function update(
        Request $request,
        Property $property
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'site_plan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $sitePlan = $validated['site_plan'] ?? null;
        unset($validated['site_plan']);

        if ($sitePlan !== null) {
            $sitePlanPath = $this->storeSitePlan($sitePlan);
            $validated['site_plan_path'] = $sitePlanPath;
            $validated['site_plan_images'] = [
                $sitePlanPath,
                ...array_values(array_diff($property->sitePlanPaths(), [$property->site_plan_path])),
            ];
        }

        $property->update($validated);

        return redirect()
            ->route('admin.properties.index')
            ->with('success', 'Property berhasil diperbarui.');
    }

    private function storeSitePlan(UploadedFile $sitePlan): string
    {
        $path = $sitePlan->store('', 'site-plans');

        if ($path === false) {
            throw new RuntimeException('Denah perumahan gagal disimpan ke penyimpanan.');
        }

        return $path;
    }

    public function storeConstructionStage(Request $request, Property $property): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('construction_stages', 'name')->where('property_id', $property->id),
            ],
            'order' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('construction_stages', 'order')->where('property_id', $property->id),
            ],
            'max_progress' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'description' => ['nullable', 'string'],
        ]);

        $property->constructionStages()->create($validated);

        return back()->with('success', 'Tahapan pembangunan berhasil ditambahkan ke '.$property->name.'.');
    }

    public function updateConstructionStage(
        Request $request,
        Property $property,
        ConstructionStage $constructionStage,
    ): RedirectResponse {
        abort_unless($constructionStage->property_id === $property->id, 404);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('construction_stages', 'name')
                    ->where('property_id', $property->id)
                    ->ignore($constructionStage),
            ],
            'order' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('construction_stages', 'order')
                    ->where('property_id', $property->id)
                    ->ignore($constructionStage),
            ],
            'max_progress' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'description' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($constructionStage, $validated): void {
            $lockedStage = ConstructionStage::query()
                ->whereKey($constructionStage->id)
                ->lockForUpdate()
                ->firstOrFail();
            $itemWeight = round((float) $lockedStage->items()->sum('weight'), 2);

            if (round((float) $validated['max_progress'], 2) < $itemWeight) {
                throw ValidationException::withMessages([
                    'max_progress' => 'Bobot kelompok tidak boleh lebih kecil dari total bobot rincian pekerjaan.',
                ]);
            }

            $lockedStage->update($validated);
        });

        return back()->with('success', 'Tahapan pembangunan berhasil diperbarui di '.$property->name.'.');
    }

    public function destroyConstructionStage(
        Property $property,
        ConstructionStage $constructionStage,
    ): RedirectResponse {
        abort_unless($constructionStage->property_id === $property->id, 404);

        DB::transaction(function () use ($constructionStage): void {
            $constructionStage->progresses()->delete();
            $constructionStage->delete();
        });

        return back()->with('success', 'Tahapan pembangunan dan progress kavling terkait berhasil dihapus.');
    }

    public function destroy(Property $property): RedirectResponse
    {
        if (
            $property->blocks()->exists() ||
            $property->commonFacilities()->exists() ||
            $property->pemberkasanDocuments()->exists() ||
            $property->incomeTransactions()->exists() ||
            $property->expenseTransactions()->exists() ||
            $property->budgets()->exists()
            || $property->constructionStages()->exists()
        ) {
            return redirect()
                ->route('admin.properties.index')
                ->with('error', 'Property tidak dapat dihapus karena masih memiliki data terkait.');
        }

        $property->delete();

        return redirect()
            ->route('admin.properties.index')
            ->with('success', 'Property berhasil dihapus.');
    }
}
