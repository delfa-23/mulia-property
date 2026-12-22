@props([
    'property' => null,
    'sitePlanPath' => null,
    'lots' => collect(),
    'areas' => collect(),
    'selectedLotId' => null,
    'manageUrl' => null,
    'dashboardUrl',
    'detailMode' => 'panel',
    'managementRole' => null,
    'wide' => false,
])

@php
    $lotStatuses = collect(config('lot_statuses'))->except(['finish', 'cancelled'])->all();
    $sitePlanPath ??= $property?->sitePlanPaths()[0] ?? null;
    $positionForLot = fn ($lot) => $lot->site_plan_positions[$sitePlanPath] ?? (
        $sitePlanPath === $property?->site_plan_path ? $lot->map_coordinates : null
    );
    $visibleLotStatus = fn (string $status): string => match ($status) {
        'finish' => 'akad',
        'cancelled' => 'blocked',
        default => $status,
    };
    $lotsById = $lots->keyBy('id');
    $mappedLotIds = $areas->whereNotNull('lot_id')->pluck('lot_id');
    $legacyMappedLots = $lots
        ->filter(fn ($lot): bool => is_array($positionForLot($lot)) && ! $mappedLotIds->contains($lot->id))
        ->values();
    $mappedLotCount = $mappedLotIds->merge($legacyMappedLots->pluck('id'))->unique()->count();
    $sitePlanCropBounds = ['x' => 0, 'y' => 0, 'width' => 100, 'height' => 100];
    $cardPaletteForStatus = fn (string $status): array => match ($status) {
        'booked' => ['background' => '#dcf5e6', 'border' => '#15803d', 'label' => '#166534'],
        'process' => ['background' => '#fff1c4', 'border' => '#a16207', 'label' => '#854d0e'],
        'akad' => ['background' => '#fee2e2', 'border' => '#b91c1c', 'label' => '#991b1b'],
        'blocked' => ['background' => '#e2e8f0', 'border' => '#475569', 'label' => '#334155'],
        default => ['background' => '#ffffff', 'border' => '#d8dfdc', 'label' => '#74807c'],
    };
    $documentCategoryDefinitions = [
        [
            'label' => 'BI Checking',
            'card_label' => 'BI',
            'document_types' => array_merge(
                \App\Services\PemberkasanDocumentService::BI_CHECKING_DOCUMENT_TYPES,
                \App\Services\PemberkasanDocumentService::LEGACY_BI_CHECKING_DOCUMENT_TYPES,
            ),
        ],
        [
            'label' => 'Berkas Customer',
            'card_label' => 'Customer',
            'document_types' => array_merge(
                \App\Services\PemberkasanDocumentService::ADDITIONAL_MARKETING_DOCUMENT_TYPES,
                ['KK'],
            ),
        ],
        [
            'label' => 'Berkas Properti',
            'card_label' => 'Properti',
            'document_types' => \App\Services\PemberkasanDocumentService::PROPERTY_DOCUMENT_TYPES,
        ],
    ];
    $documentStatusesForBooking = function ($booking) use ($documentCategoryDefinitions) {
        $documents = $booking?->pemberkasanDocuments ?? collect();

        return collect($documentCategoryDefinitions)
            ->map(fn (array $category): array => [
                'label' => $category['label'],
                'card_label' => $category['card_label'],
                'has_document' => $documents->contains(
                    fn ($document): bool => $document->status === 'uploaded'
                        && in_array($document->document_type, $category['document_types'], true),
                ),
            ])
            ->values();
    };
    $paymentSummaryService = app(\App\Services\BookingPaymentSummaryService::class);
    $paymentDataForBooking = function ($booking, $lot) use ($paymentSummaryService, $property): ?array {
        if (! $booking) {
            return null;
        }

        $booking->setRelation('lot', $lot);
        $lot->block->setRelation('property', $property);
        $summary = $paymentSummaryService->summarize($booking);
        $paid = (float) $summary['total_paid_price'];
        $housePrice = (float) $summary['house_price'];

        return [
            'paid' => $paid,
            'unpaid' => max(0, $housePrice - $paid),
        ];
    };
@endphp

<section id="site-plan" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-[#10233D]">Denah Perumahan</h2>
            <p class="mt-1 text-sm text-slate-500">
                @if($property)
                    {{ $property->name }} · klik area kavling untuk melihat detail
                @else
                    Pilih perumahan untuk menampilkan denah kavling.
                @endif
            </p>
        </div>
        @if($manageUrl)
            <a href="{{ $manageUrl }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-[#10233D] hover:bg-slate-50">
                Kelola Denah
            </a>
        @endif
    </div>

    @if(!$property)
        <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
            Pilih perumahan pada filter di atas, lalu tekan Terapkan untuk melihat denahnya.
        </p>
    @elseif(!$sitePlanPath)
        <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
            Denah belum diunggah untuk perumahan ini.
            @if($manageUrl)
                <a href="{{ $manageUrl }}" class="font-semibold text-blue-700 underline">Unggah denah</a>.
            @endif
        </p>
    @else
        <div class="grid gap-4 {{ $wide ? 'grid-cols-1' : 'xl:grid-cols-[minmax(0,1fr)_18rem]' }}" data-site-plan-viewer data-property-id="{{ $property->id }}" data-dashboard-url="{{ $dashboardUrl }}">
            <div class="space-y-2">
                <div class="flex items-center gap-2" aria-label="Kontrol zoom siteplan">
                    <button type="button" data-site-plan-zoom-in class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700">Zoom +</button>
                    <button type="button" data-site-plan-zoom-out class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700">Zoom −</button>
                    <button type="button" data-site-plan-zoom-reset class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700">Reset</button>
                    <span data-site-plan-zoom-label class="text-xs tabular-nums text-slate-500">100%</span>
                </div>
                <div data-site-plan-viewport class="min-w-0 select-none overflow-auto rounded-lg border border-slate-200 bg-slate-50 p-2">
                    <div data-site-plan-zoom-content class="relative" style="width: 100%;">
                        <img data-site-plan-image src="{{ $property->sitePlanUrl($sitePlanPath) }}" alt="" aria-hidden="true" class="hidden" draggable="false">
                        <svg
                            data-site-plan-map
                            data-site-plan-crop-width="{{ $sitePlanCropBounds['width'] }}"
                            data-site-plan-crop-height="{{ $sitePlanCropBounds['height'] }}"
                            viewBox="{{ $sitePlanCropBounds['x'] }} {{ $sitePlanCropBounds['y'] }} {{ $sitePlanCropBounds['width'] }} {{ $sitePlanCropBounds['height'] }}"
                            preserveAspectRatio="none"
                            class="block w-full select-none"
                            draggable="false"
                            style="aspect-ratio: {{ $sitePlanCropBounds['width'] / $sitePlanCropBounds['height'] }};"
                            role="img"
                            aria-label="Denah {{ $property->name }} dengan area kavling"
                        >
                            <image href="{{ $property->sitePlanUrl($sitePlanPath) }}" x="0" y="0" width="100" height="100" preserveAspectRatio="none"></image>
                            @foreach($areas as $area)
                                @php
                                    $lot = $lotsById->get($area->lot_id);
                                    if ($lot && (int) $lot->block->property_id !== (int) $property->id) {
                                        $lot = null;
                                    }
                                    $status = $lot
                                        ? ($lotStatuses[$visibleLotStatus($lot->status)] ?? ['label' => ucfirst($lot->status), 'color' => '#64748b', 'fill' => '#94a3b8'])
                                        : ['label' => 'Belum tertaut', 'color' => '#475569', 'fill' => '#cbd5e1'];
                                    $lotLabel = $lot ? $lot->block->name.'/'.$lot->lot_number : ($area->label ?: 'Area belum tertaut');
                                    $points = implode(' ', array_map(
                                        fn (array $point): string => number_format($point['x'], 4, '.', '').','.number_format($point['y'], 4, '.', ''),
                                        $area->polygon,
                                    ));
                                    $polygonX = array_column($area->polygon, 'x');
                                    $polygonY = array_column($area->polygon, 'y');
                                    $cardBounds = [
                                        'x' => min($polygonX),
                                        'y' => min($polygonY),
                                        'width' => max($polygonX) - min($polygonX),
                                        'height' => max($polygonY) - min($polygonY),
                                    ];
                                    $cardX = $cardBounds['x'];
                                    $cardY = $cardBounds['y'];
                                    $cardWidth = $cardBounds['width'];
                                    $cardHeight = $cardBounds['height'];
                                    $cardShortSide = min($cardWidth, $cardHeight);
                                    $cardBorderWidth = $cardShortSide * 0.025;
                                    $cardBorderRadius = $cardShortSide * 0.12;
                                    $booking = $lot?->bookings->first();
                                    $paymentData = $paymentDataForBooking($booking, $lot);
                                    $constructionProgress = $lot?->constructionProgressPercentage() ?? 0;
                                    $documentStatuses = $documentStatusesForBooking($booking);
                                    $documentStatusDescription = $documentStatuses
                                        ->map(fn (array $category): string => $category['label'].': '.($category['has_document'] ? 'Ada berkas' : 'Kosong'))
                                        ->implode(', ');
                                    $documentCategoryPayload = $documentStatuses
                                        ->map(fn (array $category): array => [
                                            'label' => $category['label'],
                                            'has_document' => $category['has_document'],
                                        ])
                                        ->all();
                                    $visibleStatus = $visibleLotStatus($lot?->status ?? 'available');
                                    $cardStatusLabel = strtoupper(match ($visibleStatus) {
                                        'available' => 'KOSONG',
                                        'blocked' => 'DIBLOKIR',
                                        default => $status['label'],
                                    });
                                    $cardPalette = $cardPaletteForStatus($visibleStatus);
                                    $cardCustomer = $booking?->customer?->name
                                        ?: ($visibleStatus === 'available' && $lot?->land_area
                                            ? number_format((float) $lot->land_area, 1, ',', '.').' m²'
                                            : 'Belum ada customer');
                                    $cardCustomerFontSize = $cardShortSide * 0.13;
                                    $cardCustomerCharactersPerLine = max(6, (int) floor(
                                        $cardWidth / max(0.1, $cardCustomerFontSize * 0.55 * 1.25),
                                    ));
                                    $cardCustomerLines = array_slice(
                                        explode("\n", wordwrap($cardCustomer, $cardCustomerCharactersPerLine, "\n")),
                                        0,
                                        4,
                                    );
                                    $cardCustomerStart = 0.54 - (count($cardCustomerLines) - 1) * 0.045;
                                @endphp
                                <defs>
                                    <clipPath id="site-plan-clip-{{ $property->id }}-{{ $area->id }}">
                                        <polygon points="{{ $points }}"></polygon>
                                    </clipPath>
                                </defs>
                                <polygon
                                    data-site-plan-lot
                                    data-area-id="{{ $area->id }}"
                                    data-lot-id="{{ $lot?->id }}"
                                    data-lot-mapped="{{ $lot ? 'true' : 'false' }}"
                                    data-lot-label="{{ $lotLabel }}"
                                    data-lot-status="{{ $status['label'] }}"
                                    data-lot-color="{{ $status['color'] }}"
                                    data-lot-document-categories="{{ json_encode($documentCategoryPayload) }}"
                                    data-lot-construction-progress="{{ number_format($constructionProgress, 2, '.', '') }}"
                                    data-lot-card-width="{{ number_format($cardBounds['width'], 4, '.', '') }}"
                                    data-lot-card-height="{{ number_format($cardBounds['height'], 4, '.', '') }}"
                                    data-lot-price="{{ $lot?->house_price }}"
                                    data-lot-land-area="{{ $lot?->land_area }}"
                                    data-lot-building-area="{{ $lot?->building_area }}"
                                    data-lot-bedrooms="{{ $lot?->bedrooms }}"
                                    data-lot-bathrooms="{{ $lot?->bathrooms }}"
                                    data-lot-notes="{{ $lot?->notes }}"
                                    data-lot-progress-image="{{ $lot?->constructionProgressPhotos->first()?->photoUrl($property, $lot->block, $lot) ?? '' }}"
                                    data-lot-property="{{ $property->name }}"
                                    data-lot-block="{{ $lot?->block->name }}"
                                    data-lot-number="{{ $lot?->lot_number }}"
                                    data-lot-customer="{{ $booking?->customer?->name }}"
                                    data-lot-sales="{{ $booking?->sales?->name }}"
                                    data-lot-booking-status="{{ $booking?->status }}"
                                    data-lot-paid="{{ $paymentData ? number_format($paymentData['paid'], 2, '.', '') : '' }}"
                                    data-lot-unpaid="{{ $paymentData ? number_format($paymentData['unpaid'], 2, '.', '') : '' }}"
                                    data-lot-action-url="{{ $managementRole === 'admin' && $lot ? route('admin.properties.blocks.lots.edit', [$property, $lot->block, $lot]) : '' }}"
                                    data-lot-action-label="{{ $managementRole === 'admin' ? 'Edit kavling' : '' }}"
                                    points="{{ $points }}"
                                    fill="{{ $status['fill'] }}"
                                    fill-opacity="0.42"
                                    stroke="{{ $status['color'] }}"
                                    stroke-width="0.28"
                                    vector-effect="non-scaling-stroke"
                                    tabindex="0"
                                    role="button"
                                    aria-label="{{ $lot ? 'Kavling '.$lotLabel.', '.$status['label'] : $lotLabel }}"
                                    aria-pressed="{{ (string) $selectedLotId === (string) $lot?->id && $lot ? 'true' : 'false' }}"
                                    class="cursor-pointer transition hover:fill-opacity-70 focus:outline-none"
                                />
                                @if($lot)
                                    <g
                                        clip-path="url(#site-plan-clip-{{ $property->id }}-{{ $area->id }})"
                                        pointer-events="none"
                                        role="group"
                                        aria-label="Kavling {{ $lotLabel }}, {{ $status['label'] }}, progress pembangunan {{ number_format($constructionProgress, 0) }} persen{{ $booking?->customer?->name ? ', '.$booking->customer->name : '' }}, kategori berkas: {{ $documentStatusDescription }}"
                                    >
                                        <rect x="{{ $cardX }}" y="{{ $cardY }}" width="{{ $cardWidth }}" height="{{ $cardHeight }}" rx="{{ $cardBorderRadius }}" fill="{{ $cardPalette['background'] }}" stroke="{{ $cardPalette['border'] }}" stroke-width="{{ $cardBorderWidth }}"></rect>
                                        <text data-site-plan-card-text="{{ $cardX + $cardWidth / 2 }}" x="{{ $cardX + $cardWidth / 2 }}" y="{{ $cardY + $cardHeight * 0.12 }}" text-anchor="middle" dominant-baseline="middle" font-size="{{ $cardShortSide * 0.14 }}" font-weight="700" fill="{{ $cardPalette['label'] }}">{{ $cardStatusLabel }}</text>
                                        <text data-site-plan-card-text="{{ $cardX + $cardWidth / 2 }}" x="{{ $cardX + $cardWidth / 2 }}" y="{{ $cardY + $cardHeight * 0.31 }}" text-anchor="middle" dominant-baseline="middle" font-size="{{ $cardShortSide * 0.23 }}" font-weight="800" fill="#10233d">{{ $lotLabel }}</text>
                                        <text data-site-plan-card-text="{{ $cardX + $cardWidth / 2 }}" text-anchor="middle" dominant-baseline="middle" font-size="{{ $cardCustomerFontSize }}" fill="#263b35">
                                            @foreach($cardCustomerLines as $lineIndex => $line)
                                                <tspan x="{{ $cardX + $cardWidth / 2 }}" y="{{ $cardY + $cardHeight * ($cardCustomerStart + $lineIndex * 0.09) }}">{{ $line }}</tspan>
                                            @endforeach
                                        </text>
                                        <rect x="{{ $cardX + $cardWidth * 0.1 }}" y="{{ $cardY + $cardHeight * 0.78 }}" width="{{ $cardWidth * 0.8 }}" height="{{ $cardHeight * 0.17 }}" rx="{{ $cardHeight * 0.085 }}" fill="#64748b" fill-opacity="0.20" role="progressbar" aria-label="Progress pembangunan {{ $lotLabel }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($constructionProgress) }}"></rect>
                                        <rect x="{{ $cardX + $cardWidth * 0.1 }}" y="{{ $cardY + $cardHeight * 0.78 }}" width="{{ $cardWidth * 0.8 * min(100, max(0, $constructionProgress)) / 100 }}" height="{{ $cardHeight * 0.17 }}" rx="{{ $cardHeight * 0.085 }}" fill="#24966e"></rect>
                                        <text data-site-plan-card-text="{{ $cardX + $cardWidth / 2 }}" x="{{ $cardX + $cardWidth / 2 }}" y="{{ $cardY + $cardHeight * 0.865 }}" text-anchor="middle" dominant-baseline="middle" font-size="{{ $cardShortSide * 0.14 }}" font-weight="800" fill="{{ $constructionProgress >= 50 ? '#ffffff' : '#205c45' }}">{{ number_format($constructionProgress, 0) }}%</text>
                                    </g>
                                @endif
                            @endforeach
                            @foreach($legacyMappedLots as $lot)
                                @php
                                    $coordinates = $positionForLot($lot);
                                    $status = $lotStatuses[$visibleLotStatus($lot->status)] ?? ['label' => ucfirst($lot->status), 'color' => '#64748b', 'fill' => '#94a3b8'];
                                    $label = $lot->block->name.'/'.$lot->lot_number;
                                    $booking = $lot->bookings->first();
                                    $paymentData = $paymentDataForBooking($booking, $lot);
                                    $editableBooking = $booking && $booking->status !== 'finish' ? $booking : null;
                                    $legacyPoints = [
                                        ['x' => $coordinates['x'], 'y' => $coordinates['y']],
                                        ['x' => $coordinates['x'] + $coordinates['width'], 'y' => $coordinates['y']],
                                        ['x' => $coordinates['x'] + $coordinates['width'], 'y' => $coordinates['y'] + $coordinates['height']],
                                        ['x' => $coordinates['x'], 'y' => $coordinates['y'] + $coordinates['height']],
                                    ];
                                    $points = implode(' ', array_map(
                                        fn (array $point): string => number_format($point['x'], 4, '.', '').','.number_format($point['y'], 4, '.', ''),
                                        $legacyPoints,
                                    ));
                                    $cardBounds = [
                                        'x' => $coordinates['x'],
                                        'y' => $coordinates['y'],
                                        'width' => $coordinates['width'],
                                        'height' => $coordinates['height'],
                                    ];
                                    $cardX = $cardBounds['x'];
                                    $cardY = $cardBounds['y'];
                                    $cardWidth = $cardBounds['width'];
                                    $cardHeight = $cardBounds['height'];
                                    $cardShortSide = min($cardWidth, $cardHeight);
                                    $cardBorderWidth = $cardShortSide * 0.025;
                                    $cardBorderRadius = $cardShortSide * 0.12;
                                    $constructionProgress = $lot->constructionProgressPercentage();
                                    $documentStatuses = $documentStatusesForBooking($booking);
                                    $documentStatusDescription = $documentStatuses
                                        ->map(fn (array $category): string => $category['label'].': '.($category['has_document'] ? 'Ada berkas' : 'Kosong'))
                                        ->implode(', ');
                                    $documentCategoryPayload = $documentStatuses
                                        ->map(fn (array $category): array => [
                                            'label' => $category['label'],
                                            'has_document' => $category['has_document'],
                                        ])
                                        ->all();
                                    $visibleStatus = $visibleLotStatus($lot->status);
                                    $cardStatusLabel = strtoupper(match ($visibleStatus) {
                                        'available' => 'KOSONG',
                                        'blocked' => 'DIBLOKIR',
                                        default => $status['label'],
                                    });
                                    $cardPalette = $cardPaletteForStatus($visibleStatus);
                                    $cardCustomer = $booking?->customer?->name
                                        ?: ($visibleStatus === 'available' && $lot->land_area
                                            ? number_format((float) $lot->land_area, 1, ',', '.').' m²'
                                            : 'Belum ada customer');
                                    $cardCustomerFontSize = $cardShortSide * 0.13;
                                    $cardCustomerCharactersPerLine = max(6, (int) floor(
                                        $cardWidth / max(0.1, $cardCustomerFontSize * 0.55 * 1.25),
                                    ));
                                    $cardCustomerLines = array_slice(
                                        explode("\n", wordwrap($cardCustomer, $cardCustomerCharactersPerLine, "\n")),
                                        0,
                                        4,
                                    );
                                    $cardCustomerStart = 0.54 - (count($cardCustomerLines) - 1) * 0.045;
                                @endphp
                                <defs>
                                    <clipPath id="site-plan-clip-{{ $property->id }}-legacy-{{ $lot->id }}">
                                        <polygon points="{{ $points }}"></polygon>
                                    </clipPath>
                                </defs>
                                <polygon
                                    data-site-plan-lot
                                    data-lot-id="{{ $lot->id }}"
                                    data-lot-mapped="true"
                                    data-lot-label="{{ $label }}"
                                    data-lot-status="{{ $status['label'] }}"
                                    data-lot-color="{{ $status['color'] }}"
                                    data-lot-document-categories="{{ json_encode($documentCategoryPayload) }}"
                                    data-lot-construction-progress="{{ number_format($constructionProgress, 2, '.', '') }}"
                                    data-lot-card-width="{{ number_format($cardBounds['width'], 4, '.', '') }}"
                                    data-lot-card-height="{{ number_format($cardBounds['height'], 4, '.', '') }}"
                                    data-lot-price="{{ $lot->house_price }}"
                                    data-lot-land-area="{{ $lot->land_area }}"
                                    data-lot-building-area="{{ $lot->building_area }}"
                                    data-lot-bedrooms="{{ $lot->bedrooms }}"
                                    data-lot-bathrooms="{{ $lot->bathrooms }}"
                                    data-lot-notes="{{ $lot->notes }}"
                                    data-lot-progress-image="{{ $lot->constructionProgressPhotos->first()?->photoUrl($property, $lot->block, $lot) ?? '' }}"
                                    data-lot-property="{{ $property->name }}"
                                    data-lot-block="{{ $lot->block->name }}"
                                    data-lot-number="{{ $lot->lot_number }}"
                                    data-lot-customer="{{ $booking?->customer?->name }}"
                                    data-lot-sales="{{ $booking?->sales?->name }}"
                                    data-lot-booking-status="{{ $booking?->status }}"
                                    data-lot-paid="{{ $paymentData ? number_format($paymentData['paid'], 2, '.', '') : '' }}"
                                    data-lot-unpaid="{{ $paymentData ? number_format($paymentData['unpaid'], 2, '.', '') : '' }}"
                                    data-lot-action-url="{{ $managementRole === 'admin' ? route('admin.properties.blocks.lots.edit', [$property, $lot->block, $lot]) : '' }}"
                                    data-lot-action-label="{{ $managementRole === 'admin' ? 'Edit kavling' : '' }}"
                                    points="{{ $points }}"
                                    fill="{{ $status['fill'] }}"
                                    fill-opacity="0.42"
                                    stroke="{{ $status['color'] }}"
                                    stroke-width="0.28"
                                    vector-effect="non-scaling-stroke"
                                    tabindex="0"
                                    role="button"
                                    aria-label="Kavling {{ $label }}, {{ $status['label'] }}"
                                    aria-pressed="{{ (string) $selectedLotId === (string) $lot->id ? 'true' : 'false' }}"
                                    class="cursor-pointer transition hover:fill-opacity-70 focus:outline-none"
                                />
                                <g
                                    clip-path="url(#site-plan-clip-{{ $property->id }}-legacy-{{ $lot->id }})"
                                    pointer-events="none"
                                    role="group"
                                    aria-label="Kavling {{ $label }}, {{ $status['label'] }}, progress pembangunan {{ number_format($constructionProgress, 0) }} persen{{ $booking?->customer?->name ? ', '.$booking->customer->name : '' }}, kategori berkas: {{ $documentStatusDescription }}"
                                >
                                    <rect x="{{ $cardX }}" y="{{ $cardY }}" width="{{ $cardWidth }}" height="{{ $cardHeight }}" rx="{{ $cardBorderRadius }}" fill="{{ $cardPalette['background'] }}" stroke="{{ $cardPalette['border'] }}" stroke-width="{{ $cardBorderWidth }}"></rect>
                                    <text data-site-plan-card-text="{{ $cardX + $cardWidth / 2 }}" x="{{ $cardX + $cardWidth / 2 }}" y="{{ $cardY + $cardHeight * 0.12 }}" text-anchor="middle" dominant-baseline="middle" font-size="{{ $cardShortSide * 0.14 }}" font-weight="700" fill="{{ $cardPalette['label'] }}">{{ $cardStatusLabel }}</text>
                                    <text data-site-plan-card-text="{{ $cardX + $cardWidth / 2 }}" x="{{ $cardX + $cardWidth / 2 }}" y="{{ $cardY + $cardHeight * 0.31 }}" text-anchor="middle" dominant-baseline="middle" font-size="{{ $cardShortSide * 0.23 }}" font-weight="800" fill="#10233d">{{ $label }}</text>
                                    <text data-site-plan-card-text="{{ $cardX + $cardWidth / 2 }}" text-anchor="middle" dominant-baseline="middle" font-size="{{ $cardCustomerFontSize }}" fill="#263b35">
                                        @foreach($cardCustomerLines as $lineIndex => $line)
                                            <tspan x="{{ $cardX + $cardWidth / 2 }}" y="{{ $cardY + $cardHeight * ($cardCustomerStart + $lineIndex * 0.09) }}">{{ $line }}</tspan>
                                        @endforeach
                                    </text>
                                    <rect x="{{ $cardX + $cardWidth * 0.1 }}" y="{{ $cardY + $cardHeight * 0.78 }}" width="{{ $cardWidth * 0.8 }}" height="{{ $cardHeight * 0.17 }}" rx="{{ $cardHeight * 0.085 }}" fill="#64748b" fill-opacity="0.20" role="progressbar" aria-label="Progress pembangunan {{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($constructionProgress) }}"></rect>
                                    <rect x="{{ $cardX + $cardWidth * 0.1 }}" y="{{ $cardY + $cardHeight * 0.78 }}" width="{{ $cardWidth * 0.8 * min(100, max(0, $constructionProgress)) / 100 }}" height="{{ $cardHeight * 0.17 }}" rx="{{ $cardHeight * 0.085 }}" fill="#24966e"></rect>
                                    <text data-site-plan-card-text="{{ $cardX + $cardWidth / 2 }}" x="{{ $cardX + $cardWidth / 2 }}" y="{{ $cardY + $cardHeight * 0.865 }}" text-anchor="middle" dominant-baseline="middle" font-size="{{ $cardShortSide * 0.14 }}" font-weight="800" fill="{{ $constructionProgress >= 50 ? '#ffffff' : '#205c45' }}">{{ number_format($constructionProgress, 0) }}%</text>
                                </g>
                            @endforeach
                        </svg>
                    </div>
                </div>
            </div>

            <aside @class([
                'space-y-4 xl:flex xl:min-h-full xl:flex-col xl:justify-between xl:space-y-0' => ! $wide,
                'space-y-4',
                'flex flex-wrap items-start gap-4' => $wide,
            ])>
                <div @class([
                    'flex flex-col gap-3',
                    'xl:flex-1 xl:justify-evenly' => ! $wide,
                ]) aria-label="Keterangan warna status kavling">
                    @foreach($lotStatuses as $status)
                        <span @class([
                            'inline-flex items-center gap-2 text-sm font-medium text-slate-800',
                            'xl:min-h-12 xl:rounded-lg xl:border xl:border-slate-200 xl:bg-slate-50 xl:px-3 xl:py-2' => ! $wide,
                        ])>
                            <span class="size-4 shrink-0 rounded-full border-2 shadow-sm" style="background-color: {{ $status['color'] }}; border-color: {{ $status['color'] }}"></span>
                            {{ $status['label'] }}
                        </span>
                    @endforeach
                </div>

                <p data-site-plan-empty class="rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-500">
                    Pilih area kavling pada denah untuk melihat detailnya.
                </p>

                @if($detailMode === 'modal')
                    <dialog data-site-plan-modal aria-label="Detail kavling" class="fixed inset-0 m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-xl border-0 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/60">
                @endif
                <div data-site-plan-detail @if($detailMode === 'panel') hidden @endif class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Detail kavling terpilih</p>
                            <h3 data-site-plan-lot-label class="mt-1 text-xl font-bold text-[#10233D]"></h3>
                        </div>
                        @if($detailMode === 'modal')
                            <button type="button" data-site-plan-modal-close class="rounded-md px-2 py-1 text-sm font-semibold text-slate-500 hover:bg-slate-100 hover:text-slate-900">Tutup</button>
                        @endif
                    </div>
                    <span data-site-plan-lot-status class="mt-2 inline-flex rounded-full px-3 py-1.5 text-sm font-semibold"></span>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div><dt class="text-xs text-slate-500">Perumahan</dt><dd data-site-plan-lot-property class="font-medium"></dd></div>
                        <div><dt class="text-xs text-slate-500">Blok / Kavling</dt><dd data-site-plan-lot-block class="font-medium"></dd></div>
                        <div data-site-plan-customer-row hidden><dt class="text-xs text-slate-500">Konsumen</dt><dd data-site-plan-lot-customer class="font-medium"></dd></div>
                        <div data-site-plan-sales-row hidden><dt class="text-xs text-slate-500">Sales</dt><dd data-site-plan-lot-sales class="font-medium"></dd></div>
                    </dl>
                    <dl data-site-plan-spec-section hidden class="mt-4 grid grid-cols-2 gap-3 rounded-lg bg-slate-50 p-3 text-sm">
                        <div data-site-plan-land-area-row hidden><dt class="text-xs text-slate-500">Luas Tanah</dt><dd data-site-plan-lot-land-area class="font-medium"></dd></div>
                        <div data-site-plan-building-area-row hidden><dt class="text-xs text-slate-500">Luas Bangunan</dt><dd data-site-plan-lot-building-area class="font-medium"></dd></div>
                        <div data-site-plan-bedrooms-row hidden><dt class="text-xs text-slate-500">Kamar Tidur</dt><dd data-site-plan-lot-bedrooms class="font-medium"></dd></div>
                        <div data-site-plan-bathrooms-row hidden><dt class="text-xs text-slate-500">Kamar Mandi</dt><dd data-site-plan-lot-bathrooms class="font-medium"></dd></div>
                    </dl>
                    <section data-site-plan-document-section hidden class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status Berkas per Kategori</h4>
                        <div data-site-plan-document-categories class="mt-3 space-y-2 text-sm"></div>
                    </section>
                    <p data-site-plan-unmapped hidden class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">Area ini belum dihubungkan dengan record kavling.</p>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div>
                            <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Foto Progress Terbaru</p>
                            <div data-site-plan-lot-images hidden class="grid grid-cols-2 gap-2"></div>
                            <p data-site-plan-lot-image-empty class="flex aspect-4/3 items-center justify-center rounded-lg bg-slate-100 px-2 text-center text-xs text-slate-500">Foto progress belum tersedia</p>
                        </div>
                        <div>
                            <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Denah Perumahan</p>
                            <img src="{{ $property->sitePlanUrl($sitePlanPath) }}" alt="Denah {{ $property->name }}" class="aspect-4/3 w-full rounded-lg bg-slate-100 object-contain">
                        </div>
                    </div>

                    <div data-site-plan-price-section class="mt-4 rounded-lg bg-slate-50 p-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Harga</p>
                        <p data-site-plan-lot-price class="mt-1 text-lg font-bold text-[#10233D]"></p>
                    </div>

                    <section data-site-plan-payment-section hidden class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ringkasan Pembayaran</h4>
                        <div class="mt-3 grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-xs text-slate-500">Sudah Dibayar</p>
                                <p data-site-plan-lot-paid class="mt-1 font-bold text-emerald-700"></p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Belum Dibayar</p>
                                <p data-site-plan-lot-unpaid class="mt-1 font-bold text-amber-700"></p>
                            </div>
                        </div>
                    </section>

                    <div data-site-plan-notes-section class="mt-4" hidden>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan</p>
                        <p data-site-plan-lot-notes class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700"></p>
                    </div>
                    <a data-site-plan-lot-action hidden class="mt-4 inline-flex rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800"></a>
                </div>
                @if($detailMode === 'modal')
                    </dialog>
                @endif
                <dialog data-site-plan-image-modal aria-label="Foto progress pembangunan kavling" class="fixed inset-0 m-auto max-h-[92dvh] max-w-[92vw] overflow-hidden rounded-xl border-0 bg-transparent p-0 shadow-2xl backdrop:bg-slate-950/80">
                    <div class="relative flex max-h-[92dvh] items-center justify-center">
                        <button type="button" data-site-plan-image-modal-close class="absolute right-3 top-3 z-10 rounded-full bg-slate-950/75 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-950" aria-label="Tutup foto">Tutup</button>
                        <img data-site-plan-enlarged-image alt="Foto progress pembangunan kavling" class="max-h-[92dvh] max-w-[92vw] rounded-xl object-contain">
                    </div>
                </dialog>

                <p class="text-xs text-slate-400">
                    {{ $mappedLotCount }} dari {{ $lots->count() }} kavling sudah ditandai.
                </p>
            </aside>
        </div>
    @endif
</section>
