<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SitePlanBrowserController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->isAdmin() || $user?->hasValidDivisionAssignment(), 403);

        $validated = $request->validate([
            'property_id' => ['nullable', 'integer', 'exists:properties,id'],
        ]);

        $properties = Property::query()->orderBy('name')->get();
        $selectedProperty = isset($validated['property_id'])
            ? $properties->firstWhere('id', (int) $validated['property_id'])
            : null;
        $sitePlanPaths = $selectedProperty?->sitePlanPaths() ?? [];
        $requestedSitePlanPath = $request->query('site_plan_image');
        $selectedSitePlanPath = is_string($requestedSitePlanPath)
            && in_array($requestedSitePlanPath, $sitePlanPaths, true)
            ? $requestedSitePlanPath
            : ($sitePlanPaths[0] ?? null);
        $lots = $selectedProperty
            ? $selectedProperty->lots()
                ->with([
                    'block',
                    'constructionProgressPhotos' => fn ($query) => $query
                        ->whereNull('archived_at')
                        ->latest('captured_at'),
                    'constructionProgresses.stage',
                    'bookings' => fn ($query) => $query
                        ->whereIn('status', ['booking', 'process', 'akad', 'finish'])
                        ->with([
                            'customer',
                            'sales',
                            'pemberkasanDocuments:id,booking_id,document_type,status',
                            'payments',
                            'paymentOrders',
                        ])
                        ->latest('id'),
                ])
                ->orderBy('lot_number')
                ->get()
            : collect();
        $sitePlanAreas = $selectedProperty
            ? $selectedProperty->sitePlanAreas()
                ->where('site_plan_path', $selectedSitePlanPath)
                ->orderBy('id')
                ->get()
            : collect();
        $routePrefix = $user->isAdmin()
            ? 'admin'
            : ($user->isAssignedToDivision('marketing') ? 'marketing' : null);
        $indexRoute = match ($routePrefix) {
            'admin' => 'admin.site-plans.index',
            'marketing' => 'marketing.site-plans.index',
            default => 'site-plans.index',
        };
        $manageUrl = match ($routePrefix) {
            'admin' => $selectedProperty
                ? route('admin.properties.edit', [
                    'property' => $selectedProperty,
                    'site_plan_image' => $selectedSitePlanPath,
                ]).($selectedSitePlanPath ? '#site-plan-editor' : '#site-plan-upload')
                : null,
            'marketing' => null,
            default => null,
        };

        return view('site-plans.browser', [
            'properties' => $properties,
            'property' => $selectedProperty,
            'sitePlanImages' => $selectedProperty
                ? array_map(
                    fn (string $path): array => ['path' => $path, 'url' => $selectedProperty->sitePlanUrl($path)],
                    $sitePlanPaths,
                )
                : [],
            'sitePlanPath' => $selectedSitePlanPath,
            'lots' => $lots,
            'sitePlanAreas' => $sitePlanAreas,
            'indexRoute' => $indexRoute,
            'manageUrl' => $manageUrl,
            'managementRole' => $routePrefix,
        ]);
    }
}
