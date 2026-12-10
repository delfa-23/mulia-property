<x-layouts::app :title="'Progress ' . $lot->lot_number">

    @php
        $rab = $lot->budgets->sum('amount');
        $nilaiProgress = $lot->constructionProgressValue();
        $depiasi = $rab - $nilaiProgress;
        $progressFisik = $lot->constructionProgressPercentage();
        $totalStageWeight = (float) $stages->sum('max_progress');
        $isAdmin = auth()->user()->isAdmin();

        $booking = $lot->bookings->first();
        $customer = $booking?->customer;
    @endphp
    

    <div class="space-y-6">

        {{-- HEADER --}}
        <div>
            <a
                href="{{ route('pembangunan.progress.index') }}"
                class="text-sm font-medium text-gray-500 hover:text-gray-700"
            >
                ← Kembali ke Progress Kavling
            </a>

            <div class="mt-3">
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                    Progress Kavling {{ $lot->lot_number }}
                </h1>

                <p class="mt-1 text-sm text-gray-500 dark:text-zinc-400">
                    {{ $property->name }} · {{ $block->name }}
                </p>
            </div>
        </div>

        <div
            x-data="{
                modalOpen: false,
                progressId: null,
                storeUrl: @js(route('pembangunan.progress.store', [$property, $block, $lot])),
                updateUrl: @js(route('pembangunan.progress.records.update', [$property, $block, $lot, '__PROGRESS_ID__'])),
                stageId: '',
                stageName: '',
                stageWeight: 0,
                stageItemsById: @js($stages->mapWithKeys(fn ($stage) => [
                    (string) $stage->id => $stage->items->map(fn ($item) => [
                        'id' => (string) $item->id,
                        'name' => $item->name,
                        'weight' => (float) $item->weight,
                    ])->values(),
                ])->all()),
                stageItems: [],
                selectedItemIds: [],
                detailsTracked: true,
                legacyProgress: 0,
                legacyProgressActive: false,
                notes: '',

                formatRupiah(value) {
                    return `Rp ${Number(value || 0).toLocaleString('id-ID')}`;
                },

                itemSelectionLabel() {
                    return this.selectedItemIds.length
                        ? `${this.selectedItemIds.length} rincian dipilih`
                        : 'Pilih rincian yang selesai';
                },

                selectedWeight() {
                    return this.stageItems.reduce((total, item) => {
                        return this.selectedItemIds.includes(String(item.id))
                            ? total + Number(item.weight || 0)
                            : total;
                    }, 0);
                },

                calculatedProgress() {
                    const stageWeight = Number(this.stageWeight || 0);

                    return stageWeight > 0
                        ? Math.min(100, this.selectedWeight() / stageWeight * 100)
                        : 0;
                },

                markDetailsTracked() {
                    this.detailsTracked = true;
                    this.legacyProgressActive = false;
                },

                clearLegacyProgress() {
                    this.detailsTracked = true;
                    this.selectedItemIds = [];
                    this.legacyProgressActive = false;
                },

                openEditModal(button) {
                    this.progressId = button.dataset.progressId
                        ? Number(button.dataset.progressId)
                        : null;
                    this.stageId = Number(button.dataset.stageId);
                    this.stageName = button.dataset.stageName;
                    this.stageWeight = Number(button.dataset.stageWeight);
                    this.stageItems = this.stageItemsById[this.stageId] || [];
                    this.selectedItemIds = JSON.parse(button.dataset.selectedItemIds || '[]')
                        .map((itemId) => String(itemId));
                    this.detailsTracked = !this.progressId || button.dataset.detailsTracked === '1';
                    this.legacyProgress = Number(button.dataset.progress || 0);
                    this.legacyProgressActive = Boolean(this.progressId)
                        && !this.detailsTracked
                        && this.legacyProgress > 0;
                    this.notes = button.dataset.notes;
                    this.modalOpen = true;
                },

                formAction() {
                    return this.progressId
                        ? this.updateUrl.replace('__PROGRESS_ID__', this.progressId)
                        : this.storeUrl;
                },

                closeModal() {
                    this.modalOpen = false;
                }
            }"
        >


        {{-- INFORMASI KAVLING --}}
        <div class="grid gap-4 md:grid-cols-2">

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Informasi Kavling
                </h2>

                <dl class="mt-4 space-y-3 text-sm">

                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Perumahan</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">
                            {{ $property->name }}
                        </dd>
                    </div>

                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Kavling</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">
                            {{ $block->name }}/{{ $lot->lot_number }}
                        </dd>
                    </div>

                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Nama Konsumen</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">
                            {{ $customer?->name ?? '-' }}
                        </dd>
                    </div>

                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Harga Rumah</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">
                            Rp {{ number_format($lot->house_price, 0, ',', '.') }}
                        </dd>
                    </div>

                </dl>

            </div>


            {{-- RAB --}}
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Anggaran Pembangunan
                </h2>

                <dl class="mt-4 space-y-4">

                    <div>
                        <p class="text-sm text-gray-500">
                            RAB
                        </p>

                        <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">
                            Rp {{ number_format($rab, 0, ',', '.') }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">
                            Nilai Progress
                        </p>

                        <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">
                            Rp {{ number_format($nilaiProgress, 0, ',', '.') }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">
                            Depiasi
                        </p>

                        <p class="mt-1 text-xl font-bold {{ $depiasi >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            Rp {{ number_format($depiasi, 0, ',', '.') }}
                        </p>
                    </div>

                </dl>

            </div>

        </div>


        {{-- PERSEN PROGRESS --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

            <div class="flex items-center justify-between gap-4">

                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Persen Progress
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Total progress dihitung dari progress tiap tahap dikalikan bobotnya.
                    </p>
                </div>

                <span class="text-2xl font-bold text-red-700 dark:text-red-800">
                    {{ number_format($progressFisik, 2) }}%
                </span>

            </div>

            <div
                role="progressbar"
                aria-label="Persen progress"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="{{ $progressFisik }}"
                class="mt-5 h-3 overflow-hidden rounded-full bg-gray-200 dark:bg-zinc-700"
                style="height: 12px; background-color: #e5e7eb"
            >

                <div
                    class="h-full rounded-full bg-red-600"
                    style="width: {{ $progressFisik }}%; background-color: #dc2626"
                ></div>

            </div>

            <div class="mt-5 flex flex-wrap items-start justify-between gap-4">
                <form
                    method="POST"
                    action="{{ route('pembangunan.progress.photos.store', [$property, $block, $lot]) }}"
                    enctype="multipart/form-data"
                    data-camera-photo-form
                    data-photo-required="true"
                    class="space-y-3"
                >
                    @csrf
                    <video data-camera-preview playsinline autoplay muted hidden class="max-h-80 w-full rounded-lg bg-black object-contain"></video>
                    <img data-camera-captured-image alt="Pratinjau foto progress kavling" hidden class="max-h-80 w-full rounded-lg object-contain">
                    <canvas data-camera-canvas hidden></canvas>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-camera-photo hidden>
                    @error('photo')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    <p data-camera-error role="status" class="text-sm text-red-600" hidden></p>
                    <p data-camera-required-message class="text-sm text-red-600" hidden>Ambil foto progress sebelum menyimpan.</p>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" data-camera-start class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50">
                            Buka Kamera
                        </button>
                        <button type="button" data-camera-capture disabled class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">
                            Ambil Foto
                        </button>
                        <button type="button" data-camera-retake hidden class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium">
                            Ambil Ulang
                        </button>
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                            Simpan Foto
                        </button>
                    </div>
                </form>

                <a
                    href="{{ route('pembangunan.progress.photos.archive', [$property, $block, $lot]) }}"
                    class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 hover:bg-zinc-50 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-800"
                >
                    Arsip Foto
                </a>
            </div>

            @if($currentPhoto)
                <div class="mt-5 border-t border-zinc-200 pt-5 dark:border-zinc-700">
                    <p class="mb-3 text-sm font-medium text-zinc-700 dark:text-zinc-200">
                        Foto progress terbaru · {{ number_format((float) $currentPhoto->progress_percentage, 2) }}%
                        · {{ $currentPhoto->captured_at->format('d/m/Y H:i') }}
                    </p>
                    <a
                        href="{{ $currentPhoto->photoUrl($property, $block, $lot) }}"
                        target="_blank"
                        rel="noopener"
                    >
                        <img
                            src="{{ $currentPhoto->photoUrl($property, $block, $lot) }}"
                            alt="Foto progress terbaru kavling {{ $lot->lot_number }}"
                            class="max-h-96 rounded-lg object-contain"
                        >
                    </a>
                    <form
                        method="POST"
                        action="{{ route('pembangunan.progress.photos.destroy', [$property, $block, $lot, $currentPhoto]) }}"
                        class="mt-3"
                        onsubmit="return confirm('Hapus foto progress ini secara permanen?')"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                            Hapus Foto
                        </button>
                    </form>
                </div>
            @else
                <p class="mt-5 border-t border-zinc-200 pt-5 text-sm text-zinc-500 dark:border-zinc-700">
                    Belum ada foto progress untuk kavling ini.
                </p>
            @endif

        </div>

        


        {{-- TAHAPAN PEMBANGUNAN --}}
        <section class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <header class="border-b border-zinc-200 px-4 py-5 sm:px-6 dark:border-zinc-700">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                            Laporan Progress Pembangunan
                        </p>
                        <h2 class="mt-1 text-xl font-bold text-zinc-900 dark:text-white">
                            {{ $property->name }} · {{ $block->name }}/{{ $lot->lot_number }}
                        </h2>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                            Catat progress tiap tahapan dari kondisi pekerjaan di lapangan.
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 sm:min-w-64">
                        <div class="rounded-lg bg-emerald-50 px-3 py-2 dark:bg-emerald-50">
                            <p class="text-xs font-semibold text-emerald-800 dark:text-emerald-800">Progress total</p>
                            <p class="mt-1 text-lg font-bold text-emerald-900 dark:text-emerald-900">
                                {{ number_format($progressFisik, 2) }}%
                            </p>
                        </div>
                        <div class="rounded-lg bg-zinc-100 px-3 py-2 dark:bg-zinc-800">
                            <p class="text-xs text-zinc-600 dark:text-zinc-300">Total bobot</p>
                            <p class="mt-1 text-lg font-bold text-zinc-900 dark:text-white">
                                {{ number_format($totalStageWeight, 2) }}%
                            </p>
                        </div>
                    </div>
                </div>
            </header>

            <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-3 text-sm text-zinc-600 sm:px-6 dark:border-zinc-700 dark:bg-zinc-800/60 dark:text-zinc-300">
                <span class="font-semibold text-zinc-800 dark:text-zinc-100">Cara mengisi:</span>
                pilih <span class="font-semibold">Tambah Progress</span>, lalu pilih rincian pekerjaan yang sudah selesai.
                Bobot rincian terpilih dihitung otomatis menjadi progress tahap.
            </div>

            @if($stages->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="font-medium text-zinc-900 dark:text-white">Tahapan pembangunan belum diatur.</p>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Hubungi admin untuk menyiapkan tahapan dan bobot pekerjaan.</p>
                </div>
            @else
                <div class="space-y-3 p-4 md:hidden">
                    @foreach($stages as $stage)
                        @php
                            $progressData = $lot->constructionProgresses
                                ->firstWhere('stage_id', $stage->id);
                            $stageProgress = (float) ($progressData?->progress ?? 0);
                            $weightedProgress = $progressData?->weightedProgressPercentage() ?? 0;
                            $stageStatus = $stageProgress >= 100
                                ? 'Selesai'
                                : ($stageProgress > 0 ? 'Sedang dikerjakan' : 'Belum dimulai');
                        @endphp

                        <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 gap-3">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-sm font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                        {{ $stage->order }}
                                    </span>
                                    <div class="min-w-0">
                                        <h3 class="font-semibold text-zinc-900 dark:text-white">{{ $stage->name }}</h3>
                                        @if($stage->description)
                                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $stage->description }}</p>
                                        @endif
                                        @if($progressData?->details_tracked && $progressData->stageItems->isNotEmpty())
                                            <p class="mt-1 text-xs font-semibold text-emerald-800 dark:text-emerald-800">
                                                Rincian selesai: {{ $progressData->stageItems->pluck('name')->join(', ') }}
                                            </p>
                                        @elseif($progressData && (float) $progressData->progress > 0 && ! $progressData->details_tracked)
                                            <p class="mt-1 text-xs font-semibold text-amber-800 dark:text-amber-800">
                                                Progress lama belum dikaitkan dengan rincian.
                                            </p>
                                        @endif
                                    </div>
                                </div>
                                <span @class([
                                    'shrink-0 rounded-full px-2.5 py-1 text-xs font-medium',
                                    'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300' => $stageProgress <= 0,
                                    'bg-amber-100 text-amber-900 dark:bg-amber-100 dark:text-amber-900' => $stageProgress > 0 && $stageProgress < 100,
                                    'bg-emerald-100 text-emerald-900 dark:bg-emerald-100 dark:text-emerald-900' => $stageProgress >= 100,
                                ])>
                                    {{ $stageStatus }}
                                </span>
                            </div>

                            <div class="mt-4 grid grid-cols-2 gap-3">
                                <div class="rounded-lg bg-emerald-50 p-3 dark:bg-emerald-50">
                                    <p class="text-xs font-semibold text-emerald-800 dark:text-emerald-800">Bobot</p>
                                    <p class="mt-1 font-semibold text-emerald-900 dark:text-emerald-900">{{ number_format((float) $stage->max_progress, 2) }}%</p>
                                </div>
                                <div class="rounded-lg bg-orange-50 p-3 dark:bg-orange-50">
                                    <p class="text-xs font-semibold text-orange-800 dark:text-orange-800">Progress aktual</p>
                                    <p class="mt-1 font-semibold text-orange-900 dark:text-orange-900">{{ number_format($stageProgress, 2) }}%</p>
                                </div>
                            </div>

                            <div class="mt-3">
                                <div class="mb-1 flex justify-between text-xs text-zinc-500 dark:text-zinc-400">
                                    <span>Bobot hasil</span>
                                    <span class="font-semibold text-zinc-800 dark:text-zinc-200">{{ number_format($weightedProgress, 2) }}%</span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                    <div
                                        class="h-full rounded-full {{ $stageProgress >= 100 ? 'bg-emerald-600' : 'bg-orange-500' }}"
                                        style="width: {{ min(100, max(0, $stageProgress)) }}%"
                                    ></div>
                                </div>
                            </div>

                            @if($progressData?->notes || $progressData?->updated_at)
                                <div class="mt-3 border-t border-zinc-100 pt-3 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                                    @if($progressData?->notes)
                                        <p>{{ $progressData->notes }}</p>
                                    @endif
                                    @if($progressData?->updated_at)
                                        <p @class(['mt-1' => $progressData?->notes])>Terakhir diperbarui: {{ $progressData->updated_at->format('d/m/Y H:i') }}</p>
                                    @endif
                                </div>
                            @endif

                            <button
                                type="button"
                                @click="openEditModal($el)"
                                data-progress-id="{{ $progressData?->id }}"
                                data-stage-id="{{ $stage->id }}"
                                data-stage-name="{{ $stage->name }}"
                                data-stage-weight="{{ $stage->max_progress }}"
                                data-progress="{{ $progressData?->progress ?? 0 }}"
                                data-selected-item-ids="{{ json_encode($progressData?->stageItems->modelKeys() ?? []) }}"
                                data-details-tracked="{{ $progressData?->details_tracked ? '1' : '0' }}"
                                data-notes="{{ $progressData?->notes ?? '' }}"
                                class="mt-4 w-full rounded-lg bg-orange-600 px-4 py-3 text-sm font-semibold text-white hover:bg-orange-700"
                            >
                                {{ $progressData ? 'Edit Progress' : 'Tambah Progress' }}
                            </button>
                            @if($progressData && $isAdmin)
                                <form
                                    method="POST"
                                    action="{{ route('pembangunan.progress.records.destroy', [$property, $block, $lot, $progressData]) }}"
                                    class="mt-2"
                                    onsubmit="return confirm('Hapus progress tahap ini? Riwayat perubahan tetap disimpan.')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full rounded-lg border border-red-200 px-4 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50 dark:border-red-900 dark:text-red-400 dark:hover:bg-red-900/20">
                                        Hapus Progress
                                    </button>
                                </form>
                            @endif
                        </article>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-zinc-50 dark:bg-zinc-800">
                            <tr>
                                <th class="w-16 px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-zinc-500">No</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-zinc-500">Uraian Pekerjaan</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-emerald-800 dark:text-emerald-800">Bobot</th>
                                <th class="min-w-40 px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-orange-800 dark:text-orange-800">Progress</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-red-800 dark:text-red-800">Bobot Hasil</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-zinc-500">Terakhir Update</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-zinc-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @foreach($stages as $stage)
                                @php
                                    $progressData = $lot->constructionProgresses
                                        ->firstWhere('stage_id', $stage->id);
                                    $stageProgress = (float) ($progressData?->progress ?? 0);
                                    $weightedProgress = $progressData?->weightedProgressPercentage() ?? 0;
                                @endphp
                                <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                                    <td class="px-4 py-4 text-center font-medium text-zinc-500">{{ $stage->order }}</td>
                                    <td class="min-w-64 px-4 py-4">
                                        <p class="font-semibold text-zinc-900 dark:text-white">{{ $stage->name }}</p>
                                        @if($stage->description)
                                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $stage->description }}</p>
                                        @endif
                                        @if($progressData?->details_tracked && $progressData->stageItems->isNotEmpty())
                                            <p class="mt-1 text-xs font-semibold text-emerald-800 dark:text-emerald-800">
                                                Rincian selesai: {{ $progressData->stageItems->pluck('name')->join(', ') }}
                                            </p>
                                        @elseif($progressData && (float) $progressData->progress > 0 && ! $progressData->details_tracked)
                                            <p class="mt-1 text-xs font-semibold text-amber-800 dark:text-amber-800">
                                                Progress lama belum dikaitkan dengan rincian.
                                            </p>
                                        @endif
                                        @if($progressData?->notes)
                                            <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">Catatan: {{ $progressData->notes }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-right font-semibold text-emerald-800 dark:text-emerald-800">
                                        {{ number_format((float) $stage->max_progress, 2) }}%
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center justify-end gap-3">
                                            <div class="h-2 w-24 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-700">
                                                <div
                                                    class="h-full rounded-full {{ $stageProgress >= 100 ? 'bg-emerald-600' : 'bg-orange-500' }}"
                                                    style="width: {{ min(100, max(0, $stageProgress)) }}%"
                                                ></div>
                                            </div>
                                            <span class="w-16 text-right font-bold text-orange-800 dark:text-orange-800">
                                                {{ number_format($stageProgress, 2) }}%
                                            </span>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-right font-bold text-red-800 dark:text-red-800">
                                        {{ number_format($weightedProgress, 2) }}%
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-zinc-500 dark:text-zinc-400">
                                        {{ $progressData?->updated_at?->format('d/m/Y H:i') ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-right">
                                        <button
                                            type="button"
                                            @click="openEditModal($el)"
                                            data-progress-id="{{ $progressData?->id }}"
                                            data-stage-id="{{ $stage->id }}"
                                            data-stage-name="{{ $stage->name }}"
                                            data-stage-weight="{{ $stage->max_progress }}"
                                            data-progress="{{ $progressData?->progress ?? 0 }}"
                                            data-selected-item-ids="{{ json_encode($progressData?->stageItems->modelKeys() ?? []) }}"
                                            data-details-tracked="{{ $progressData?->details_tracked ? '1' : '0' }}"
                                            data-notes="{{ $progressData?->notes ?? '' }}"
                                            class="rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-700"
                                        >
                                            {{ $progressData ? 'Edit Progress' : 'Tambah Progress' }}
                                        </button>
                                        @if($progressData && $isAdmin)
                                            <form
                                                method="POST"
                                                action="{{ route('pembangunan.progress.records.destroy', [$property, $block, $lot, $progressData]) }}"
                                                class="mt-2"
                                                onsubmit="return confirm('Hapus progress tahap ini? Riwayat perubahan tetap disimpan.')"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-900 dark:text-red-400 dark:hover:bg-red-900/20">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-zinc-300 bg-zinc-50 font-semibold dark:border-zinc-600 dark:bg-zinc-800">
                            <tr>
                                <td colspan="2" class="px-4 py-4 text-right text-zinc-900 dark:text-white">Total</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-semibold text-emerald-800 dark:text-emerald-800">
                                    {{ number_format($totalStageWeight, 2) }}%
                                </td>
                                <td class="px-4 py-4 text-right font-semibold text-orange-800 dark:text-orange-800">—</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-bold text-red-800 dark:text-red-800">
                                    {{ number_format($progressFisik, 2) }}%
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </section>

        <div class="mt-6 rounded-xl border border-zinc-200 bg-white p-6 shadow-sm">
    <div class="mb-5">
        <h2 class="text-lg font-semibold text-zinc-900">
            Riwayat Progress
        </h2>

        <p class="mt-1 text-sm text-zinc-500">
            Riwayat perubahan progress pembangunan kavling.
        </p>
    </div>

    @if($progressHistories->isEmpty())
        <div class="rounded-lg border border-dashed border-zinc-300 p-8 text-center">
            <p class="text-sm text-zinc-500">
                Belum ada riwayat perubahan progress.
            </p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200">
                <thead>
                    <tr class="text-left">
                        <th class="px-4 py-3 text-xs font-semibold uppercase text-zinc-500">
                            Tanggal
                        </th>

                        <th class="px-4 py-3 text-xs font-semibold uppercase text-zinc-500">
                            Tahapan
                        </th>

                        <th class="px-4 py-3 text-xs font-semibold uppercase text-zinc-500">
                            Perubahan
                        </th>


                        <th class="px-4 py-3 text-xs font-semibold uppercase text-zinc-500">
                            Diubah Oleh
                        </th>

                        <th class="px-4 py-3 text-xs font-semibold uppercase text-zinc-500">
                            Catatan
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-zinc-100">
                    @foreach($progressHistories as $item)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-4 text-sm text-zinc-700">
                                {{ $item->created_at?->format('d/m/Y H:i') }}
                            </td>

                            <td class="px-4 py-4 text-sm font-medium text-zinc-900">
                                {{ $item->stage?->name ?? 'Tahap telah dihapus' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-4">
                                <span class="font-medium text-zinc-700">
                                    {{ number_format((float) $item->previous_progress, 2) }}%
                                </span>

                                <span class="mx-1 text-zinc-400">
                                    →
                                </span>

                                <span class="font-semibold text-zinc-900">
                                    {{ number_format((float) $item->progress, 2) }}%
                                </span>
                            </td>

                            <td class="px-4 py-4 text-sm text-zinc-700">
                                {{ $item->updatedBy?->name ?? '-' }}
                            </td>

                            <td class="px-4 py-4 text-sm text-zinc-600">
                                {{ $item->notes ?: '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
<div
    x-show="modalOpen"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4"
>
    <div
        @click.outside="closeModal()"
        class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl dark:bg-zinc-900"
    >

        <div class="mb-6">
            <h2 class="text-lg font-semibold">
                <span x-text="progressId ? 'Edit Progress' : 'Tambah Progress'"></span>
            </h2>

            <p class="mt-1 text-sm text-zinc-500">
                <span x-text="stageName"></span>
            </p>
        </div>

        <form
            method="POST"
            :action="formAction()"
        >
            @csrf
            <input type="hidden" name="_method" value="PUT" :disabled="!progressId">

            <input
                type="hidden"
                name="stage_id"
                x-model="stageId"
            >
            <input
                type="hidden"
                name="details_tracked"
                :value="detailsTracked ? '1' : '0'"
            >

            <div class="space-y-5">

                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Bobot Tahap
                    </label>

                    <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800">
                        <span x-text="stageWeight"></span>%
                    </div>
                </div>

                <div>
                    <label
                        for="modal-stage-items"
                        class="mb-2 block text-sm font-medium"
                    >
                        Rincian pekerjaan selesai
                    </label>

                    <div class="relative" x-data="{ itemsOpen: false }" @click.outside="itemsOpen = false">
                        <button
                            id="modal-stage-items"
                            type="button"
                            @click="itemsOpen = !itemsOpen"
                            :aria-expanded="itemsOpen"
                            class="flex w-full items-center justify-between rounded-lg border border-orange-300 bg-orange-50 px-4 py-2 text-left text-sm text-slate-900 transition hover:bg-orange-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-500 dark:border-orange-700 dark:bg-zinc-800 dark:text-white"
                        >
                            <span x-text="itemSelectionLabel()"></span>
                            <span
                                aria-hidden="true"
                                :class="itemsOpen ? 'rotate-180' : ''"
                                class="transition-transform"
                            >⌄</span>
                        </button>

                        <div
                            x-show="itemsOpen"
                            x-cloak
                            class="mt-2 max-h-52 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white p-2 text-slate-900 shadow-inner"
                        >
                            <template x-if="stageItems.length === 0">
                                <p class="px-3 py-2 text-sm text-slate-600">
                                    Belum ada rincian. Tambahkan rincian di Tahapan Pembangunan terlebih dahulu.
                                </p>
                            </template>
                            <template x-for="item in stageItems" :key="item.id">
                                <label class="flex cursor-pointer items-start gap-3 rounded-md border border-transparent px-3 py-2 transition hover:border-orange-200 hover:bg-orange-50 focus-within:border-orange-300 focus-within:bg-orange-50">
                                    <input
                                        type="checkbox"
                                        name="stage_item_ids[]"
                                        :value="String(item.id)"
                                        x-model="selectedItemIds"
                                        @change="markDetailsTracked()"
                                        class="mt-0.5 rounded border-slate-300 accent-orange-600 focus:ring-orange-500"
                                    >
                                    <span class="min-w-0 flex-1 break-words text-sm font-medium text-slate-900" x-text="item.name"></span>
                                    <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600" x-text="`${Number(item.weight).toFixed(2)}%`"></span>
                                </label>
                            </template>
                        </div>
                    </div>

                    <p class="mt-1 text-xs text-zinc-500">
                        Pilih beberapa rincian. Total bobot rincian terpilih menentukan progress tahap.
                    </p>
                    <div
                        x-show="legacyProgressActive"
                        x-cloak
                        class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200"
                    >
                        <p>
                            Progress lama <span class="font-semibold" x-text="`${legacyProgress.toFixed(2)}%`"></span>
                            dipertahankan sampai rincian dipilih.
                        </p>
                        <button
                            type="button"
                            @click="clearLegacyProgress()"
                            class="mt-2 font-semibold underline"
                        >
                            Mulai dari 0%
                        </button>
                    </div>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Progress tahap
                    </label>

                    <div class="rounded-lg bg-red-50 px-4 py-3 text-sm font-bold text-red-800 dark:bg-red-50 dark:text-red-800">
                        <span x-text="calculatedProgress().toFixed(2)"></span>%
                    </div>
                    <p class="mt-1 text-xs text-zinc-500">
                        Bobot rincian terpilih:
                        <span class="font-semibold" x-text="`${selectedWeight().toFixed(2)}%`"></span>
                    </p>
                </div>

                @if($isAdmin)
                <div>
                    <label
                        for="modal-notes"
                        class="mb-2 block text-sm font-medium"
                    >
                        Catatan
                    </label>

                    <textarea
                        id="modal-notes"
                        name="notes"
                        x-model="notes"
                        rows="4"
                        class="w-full rounded-lg border border-zinc-300 px-4 py-2 dark:border-zinc-600 dark:bg-zinc-800"
                        placeholder="Tambahkan catatan jika diperlukan..."
                    ></textarea>
                </div>

                @endif

            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    @click="closeModal()"
                    class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                >
                    <span x-text="progressId ? 'Simpan Perubahan' : 'Tambah Progress'"></span>
                </button>
            </div>

        </form>
    </div>
</div>

    </div>

</x-layouts::app>