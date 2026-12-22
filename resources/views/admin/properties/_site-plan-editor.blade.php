<section id="site-plan-editor" class="mt-8 space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-wide text-blue-700">Langkah 3 · Pemetaan posisi</p>
            <h2 class="mt-1 text-lg font-semibold text-gray-900">Tandai Area Kavling</h2>
            <p class="mt-1 max-w-3xl text-sm text-gray-600">
                Siteplan dipindai otomatis. Klik kotak terdeteksi, pilih kavling, lalu simpan. Gunakan mode manual jika kotaknya tidak terdeteksi.
            </p>
        </div>
        <span class="inline-flex w-fit shrink-0 items-center rounded-full bg-blue-50 px-3 py-1.5 text-sm font-semibold text-blue-800">
            <span data-site-plan-mapped-count>{{ $mappedLotCount }}</span>&nbsp;/&nbsp;{{ $lots->count() }} ditandai
        </span>
    </div>

    @if($blocks->isNotEmpty())
        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
            <h3 class="text-sm font-semibold text-slate-800">Daftar kavling yang harus dipetakan</h3>
            <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($blocks as $block)
                    <div class="flex items-center justify-between gap-3 rounded-md bg-white px-3 py-2 text-sm">
                        <span class="font-medium text-slate-700">Blok {{ $block->name }}</span>
                        <span
                            data-site-plan-block-count="{{ $block->id }}"
                            data-block-total="{{ $block->lots_count }}"
                            class="{{ $block->lots_count > 0 && $mappedLotCountsByBlock->get($block->id, 0) === $block->lots_count ? 'text-emerald-700' : 'text-slate-500' }}"
                        >
                            {{ $mappedLotCountsByBlock->get($block->id, 0) }} / {{ $block->lots_count }} ditandai
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if(count($sitePlanImages) > 1)
        <form method="GET" action="{{ route('admin.properties.edit', $property) }}" class="flex flex-col gap-2 sm:flex-row sm:items-end">
            <div class="w-full max-w-xl">
                <label for="site-plan-image" class="mb-1 block text-sm font-medium text-gray-700">Gambar siteplan yang ditandai</label>
                <select id="site-plan-image" name="site_plan_image" class="w-full rounded-lg border-gray-300 bg-white">
                    @foreach($sitePlanImages as $sitePlanImage)
                        <option value="{{ $sitePlanImage['path'] }}" @selected($sitePlanImage['path'] === $selectedSitePlanPath)>
                            Siteplan {{ $loop->iteration }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Tampilkan siteplan
            </button>
        </form>
    @endif

    @if(session('success'))
        <p role="status" class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('success') }}
        </p>
    @endif

    @if($errors->has('coordinates'))
        <p role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first('coordinates') }}
        </p>
    @endif

    @if(!$hasLots)
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Langkah 2 belum lengkap, jadi pemetaan belum bisa dimulai.</p>
            @if($lots->isEmpty())
                <p class="mt-1">Tambahkan blok terlebih dahulu, buka setiap blok, lalu masukkan semua kavlingnya. Setelah itu kembali ke halaman ini.</p>
            @elseif($incompleteBlocks->isNotEmpty())
                <p class="mt-1">Tambahkan kavling ke blok berikut terlebih dahulu: {{ $incompleteBlocks->implode(', ') }}. Setelah itu kembali ke halaman ini.</p>
            @else
                <p class="mt-1">Pastikan blok dan seluruh kavling sudah dibuat sebelum mulai menandai area denah.</p>
            @endif
            @if($manageLotsUrl)
                <a href="{{ $manageLotsUrl }}" class="mt-3 inline-flex rounded-lg bg-amber-800 px-3 py-2 font-semibold text-white hover:bg-amber-900">
                    Mulai dari kelola blok &amp; kavling →
                </a>
            @else
                <p class="mt-3">Hubungi admin untuk melengkapi blok dan kavling sebelum pemetaan dilakukan.</p>
            @endif
        </div>
    @else
        <form
            method="POST"
            action="{{ route($coordinateRoute, ['property' => $property, 'lot' => $lots->first()]) }}"
            data-site-plan-editor
            class="space-y-4"
        >
            @csrf
            @method('PUT')

            <input type="hidden" name="coordinates[x]" data-site-plan-coordinate="x" value="{{ old('coordinates.x') }}">
            <input type="hidden" name="coordinates[y]" data-site-plan-coordinate="y" value="{{ old('coordinates.y') }}">
            <input type="hidden" name="coordinates[width]" data-site-plan-coordinate="width" value="{{ old('coordinates.width') }}">
            <input type="hidden" name="coordinates[height]" data-site-plan-coordinate="height" value="{{ old('coordinates.height') }}">
            <input type="hidden" name="site_plan_image_key" value="{{ $selectedSitePlanPath }}">
            <input type="hidden" data-site-plan-ignored-candidates value="{{ json_encode($ignoredDetectionBoxes, JSON_HEX_APOS | JSON_HEX_QUOT) }}">
            <input type="hidden" data-site-plan-save-url value="{{ route('admin.properties.ignored-detection-candidates.update', $property) }}">

            <div class="overflow-auto rounded-lg border border-gray-200 bg-gray-50 p-2">
                <div data-site-plan-canvas data-site-plan-mode="detect" class="relative w-full touch-none select-none">
                    <img
                        src="{{ $property->sitePlanUrl($selectedSitePlanPath) }}"
                        alt="Denah {{ $property->name }} untuk penandaan kavling"
                        draggable="false"
                        data-site-plan-detection-image
                        class="pointer-events-none block h-auto w-full"
                    >
                    @foreach($lots as $lot)
                        @php
                            $sitePlanPosition = $lot->site_plan_positions[$selectedSitePlanPath] ?? (
                                $selectedSitePlanPath === $property->site_plan_path ? $lot->map_coordinates : null
                            );
                        @endphp
                        @if(is_array($sitePlanPosition))
                            <div
                                data-site-plan-mapped-lot="{{ $lot->id }}"
                                data-x="{{ $sitePlanPosition['x'] }}"
                                data-y="{{ $sitePlanPosition['y'] }}"
                                data-width="{{ $sitePlanPosition['width'] }}"
                                data-height="{{ $sitePlanPosition['height'] }}"
                                aria-hidden="true"
                                class="pointer-events-none absolute border border-blue-500 bg-blue-500/20"
                                style="left: {{ $sitePlanPosition['x'] }}%; top: {{ $sitePlanPosition['y'] }}%; width: {{ $sitePlanPosition['width'] }}%; height: {{ $sitePlanPosition['height'] }}%;"
                            ></div>
                        @endif
                    @endforeach
                    <div data-site-plan-candidates class="pointer-events-none absolute inset-0"></div>
                    <div data-site-plan-draft hidden aria-hidden="true" class="pointer-events-none absolute border-2 border-dashed border-orange-600 bg-orange-500/30"></div>
                </div>
            </div>

            <div data-site-plan-lot-picker hidden class="max-w-xl rounded-lg border border-blue-200 bg-blue-50 p-4">
                <label for="site-plan-lot" class="mb-1 block text-sm font-semibold text-gray-800">Kotak ini untuk kavling yang mana?</label>
                <p class="mb-2 text-xs text-gray-600">Pilih kavling untuk kotak oranye, lalu simpan. Tidak perlu muat ulang halaman.</p>
                <select id="site-plan-lot" name="lot_id" data-site-plan-lot-select class="w-full rounded-lg border-gray-300 bg-white">
                    <option value="">Pilih kavling…</option>
                    @foreach($blocks as $block)
                        <optgroup label="Blok {{ $block->name }}">
                            @foreach($lots->where('block_id', $block->id) as $lot)
                                <option
                                    value="{{ $lot->id }}"
                                    data-url="{{ route($coordinateRoute, ['property' => $property, 'lot' => $lot]) }}"
                                    data-block-id="{{ $lot->block_id }}"
                                    data-label="{{ $lot->block->name }}/{{ $lot->lot_number }}"
                                    data-x="{{ $lot->site_plan_positions[$selectedSitePlanPath]['x'] ?? ($selectedSitePlanPath === $property->site_plan_path ? ($lot->map_coordinates['x'] ?? '') : '') }}"
                                    data-y="{{ $lot->site_plan_positions[$selectedSitePlanPath]['y'] ?? ($selectedSitePlanPath === $property->site_plan_path ? ($lot->map_coordinates['y'] ?? '') : '') }}"
                                    data-width="{{ $lot->site_plan_positions[$selectedSitePlanPath]['width'] ?? ($selectedSitePlanPath === $property->site_plan_path ? ($lot->map_coordinates['width'] ?? '') : '') }}"
                                    data-height="{{ $lot->site_plan_positions[$selectedSitePlanPath]['height'] ?? ($selectedSitePlanPath === $property->site_plan_path ? ($lot->map_coordinates['height'] ?? '') : '') }}"
                                >
                                    {{ $lot->lot_number }}{{ is_array($lot->site_plan_positions[$selectedSitePlanPath] ?? null) || ($selectedSitePlanPath === $property->site_plan_path && is_array($lot->map_coordinates)) ? ' · sudah ditandai' : '' }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="button" data-site-plan-detect class="rounded-lg border border-blue-300 px-4 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-50">
                    Scan ulang kotak
                </button>
                <button type="button" data-site-plan-manual-toggle aria-pressed="false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Tarik manual
                </button>
                <button type="button" data-site-plan-delete-toggle aria-pressed="false" class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">
                    Hapus kotak
                </button>
                <button type="submit" data-site-plan-save disabled class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                    Simpan Area Kavling
                </button>
                <span data-site-plan-draw-status class="text-sm text-gray-500">Klik kotak terdeteksi untuk memilih area kavling.</span>
                <span data-site-plan-detection-status role="status" aria-live="polite" class="text-sm text-gray-500">Menyiapkan deteksi kotak otomatis...</span>
            </div>

            <dialog
                data-site-plan-confirm
                aria-label="Konfirmasi perubahan posisi kavling"
                class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border-0 bg-transparent p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/60"
            >
                <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-900/10">
                    <div class="flex items-start gap-4 border-b border-amber-100 bg-amber-50 px-6 py-5">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xl text-amber-700" aria-hidden="true">!</span>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Area kavling sudah ditandai</h3>
                            <p class="mt-1 text-sm leading-6 text-slate-600">
                                Kavling <strong data-site-plan-confirm-lot class="text-slate-900"></strong> sudah memiliki posisi pada denah. Posisi yang tersimpan akan diganti dengan area yang baru.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-col-reverse gap-2 p-5 sm:flex-row sm:justify-end">
                        <button type="button" data-site-plan-confirm-cancel class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="button" data-site-plan-confirm-accept class="rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-700 focus:outline-2 focus:outline-offset-2 focus:outline-amber-600">
                            Ya, lanjut simpan
                        </button>
                    </div>
                </div>
            </dialog>
        </form>
    @endif
</section>
