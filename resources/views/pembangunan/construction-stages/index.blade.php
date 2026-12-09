<x-layouts::app :title="__('Tahapan Pembangunan')">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">Tahapan Pembangunan</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                @if($canManageStages)
                    Susun pekerjaan per perumahan dalam kelompok dan rincian berbobot. Setiap perumahan ditampilkan berurutan ke bawah.
                @else
                    Lihat kelompok pekerjaan, rincian, dan bobot pembangunan untuk setiap perumahan.
                @endif
            </p>
        </div>

        @if(session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                <ul class="list-inside list-disc">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-col gap-5">
            @forelse($properties as $property)
                @php
                    $totalStageWeight = $property->constructionStages->sum('max_progress');
                    $romanNumerals = [
                        1 => 'I',
                        2 => 'II',
                        3 => 'III',
                        4 => 'IV',
                        5 => 'V',
                        6 => 'VI',
                        7 => 'VII',
                        8 => 'VIII',
                        9 => 'IX',
                        10 => 'X',
                        11 => 'XI',
                    ];
                @endphp
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <header class="flex flex-col gap-4 border-b border-slate-200 bg-white px-5 py-5 sm:flex-row sm:items-start sm:justify-between dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="min-w-0">
                            <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ $property->name }}</h2>
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300">
                                    {{ $property->constructionStages->count() }} kelompok
                                </span>
                                <span class="rounded-full bg-orange-50 px-3 py-1 font-medium text-orange-800 dark:bg-orange-950/40 dark:text-orange-200">
                                    Total bobot {{ number_format((float) $totalStageWeight, 2) }}%
                                </span>
                            </div>
                        </div>

                        @if($canManageStages)
                            <details class="w-full sm:w-auto sm:shrink-0">
                                <summary aria-label="Tambah kelompok pekerjaan" class="inline-flex cursor-pointer list-none items-center justify-center gap-2 rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600">
                                    <span aria-hidden="true" class="text-lg leading-none">+</span>
                                    Tambah Kelompok
                                </summary>
                                <form
                                    method="POST"
                                    action="{{ route('admin.property-construction-stages.store', $property) }}"
                                    class="mt-4 grid w-full gap-3 rounded-xl border border-orange-100 bg-orange-50/60 p-4 sm:min-w-[34rem] sm:grid-cols-2 dark:border-orange-950 dark:bg-zinc-800"
                                >
                                    @csrf
                                    <div>
                                        <label for="stage-name-{{ $property->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Nama kelompok</label>
                                        <input id="stage-name-{{ $property->id }}" name="name" required maxlength="255" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                    </div>
                                    <div>
                                        <label for="stage-order-{{ $property->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Urutan</label>
                                        <input id="stage-order-{{ $property->id }}" type="number" name="order" required min="1" value="{{ $property->constructionStages->max('order') + 1 }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                    </div>
                                    <div>
                                        <label for="stage-weight-{{ $property->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Bobot kelompok (%)</label>
                                        <input id="stage-weight-{{ $property->id }}" type="number" name="max_progress" required min="0" max="100" step="0.01" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="stage-description-{{ $property->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Rincian (opsional)</label>
                                        <textarea id="stage-description-{{ $property->id }}" name="description" rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"></textarea>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700 dark:bg-white dark:text-slate-900 dark:hover:bg-zinc-200">
                                            Simpan Kelompok
                                        </button>
                                    </div>
                                </form>
                            </details>
                        @endif
                    </header>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left text-sm">
                            <thead class="bg-slate-100 dark:bg-zinc-800">
                                <tr>
                                    <th class="w-16 px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-zinc-400">No</th>
                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-zinc-400">Rincian Pekerjaan</th>
                                    <th class="w-32 whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-zinc-400">% Bobot</th>
                                    @if($canManageStages)
                                        <th class="w-48 px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-zinc-400">Kelola</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                                @forelse($property->constructionStages as $stage)
                                    @php
                                        $stageWeight = (float) $stage->max_progress;
                                        $detailWeight = (float) $stage->items->sum('weight');
                                        $remainingDetailWeight = max(0, round($stageWeight - $detailWeight, 2));
                                        $canAddDetail = $remainingDetailWeight > 0;
                                    @endphp
                                    <tr class="bg-orange-50/70 dark:bg-orange-950/20">
                                        <td class="px-4 py-4 text-center">
                                            <span class="inline-flex size-9 items-center justify-center rounded-full bg-orange-100 text-sm font-bold text-orange-800 dark:bg-orange-900/50 dark:text-orange-200">
                                                {{ $romanNumerals[$stage->order] ?? $stage->order }}
                                            </span>
                                        </td>
                                        <td class="min-w-64 px-4 py-4">
                                            <p class="font-bold uppercase tracking-wide text-slate-900 dark:text-white">{{ $stage->name }}</p>
                                            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">
                                                Bobot rincian {{ number_format($detailWeight, 2) }}% dari {{ number_format($stageWeight, 2) }}%
                                            </p>
                                            @if($stage->description)
                                                <p class="mt-1 text-xs text-slate-600 dark:text-zinc-300">
                                                    <span class="font-semibold">Rincian:</span> {{ $stage->description }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-right">
                                            <span class="inline-flex rounded-full bg-orange-100 px-3 py-1 font-semibold text-orange-900 dark:bg-orange-900/50 dark:text-orange-100">
                                                {{ number_format($stageWeight, 2) }}%
                                            </span>
                                        </td>
                                        @if($canManageStages)
                                            <td class="px-4 py-3">
                                                <div class="flex flex-col items-end gap-2">
                                                <details>
                                                    <summary class="inline-flex cursor-pointer list-none rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-orange-300 hover:bg-orange-50 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800">
                                                        Edit Kelompok
                                                    </summary>
                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.property-construction-stages.update', [$property, $stage]) }}"
                                                        class="mt-3 grid min-w-72 gap-3 rounded-xl border border-slate-200 bg-white p-4 text-left shadow-lg sm:min-w-96 sm:grid-cols-2 dark:border-zinc-700 dark:bg-zinc-900"
                                                    >
                                                        @csrf
                                                        @method('PUT')
                                                        <div>
                                                            <label for="edit-stage-name-{{ $stage->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Nama kelompok</label>
                                                            <input id="edit-stage-name-{{ $stage->id }}" name="name" required maxlength="255" value="{{ $stage->name }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white">
                                                        </div>
                                                        <div>
                                                            <label for="edit-stage-order-{{ $stage->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Urutan</label>
                                                            <input id="edit-stage-order-{{ $stage->id }}" type="number" name="order" required min="1" value="{{ $stage->order }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white">
                                                        </div>
                                                        <div>
                                                            <label for="edit-stage-weight-{{ $stage->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Bobot kelompok (%)</label>
                                                            <input id="edit-stage-weight-{{ $stage->id }}" type="number" name="max_progress" required min="{{ number_format($detailWeight, 2, '.', '') }}" max="100" step="0.01" value="{{ number_format($stageWeight, 2, '.', '') }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white">
                                                            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Minimal {{ number_format($detailWeight, 2) }}% untuk mempertahankan rincian saat ini.</p>
                                                        </div>
                                                        <div class="sm:col-span-2">
                                                            <label for="edit-stage-description-{{ $stage->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Rincian (opsional)</label>
                                                            <textarea id="edit-stage-description-{{ $stage->id }}" name="description" rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white">{{ $stage->description }}</textarea>
                                                        </div>
                                                        <div class="sm:col-span-2">
                                                            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 dark:bg-white dark:text-slate-900 dark:hover:bg-zinc-200">
                                                                Simpan Kelompok
                                                            </button>
                                                        </div>
                                                    </form>
                                                </details>
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.property-construction-stages.destroy', [$property, $stage]) }}"
                                                    onsubmit="return confirm('Hapus kelompok ini beserta progress kavling terkait?')"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-50 dark:border-red-900 dark:bg-zinc-900 dark:text-red-300 dark:hover:bg-red-950/40">
                                                        Hapus
                                                    </button>
                                                </form>

                                                @if($canAddDetail)
                                                    <details class="w-full">
                                                        <summary aria-label="Tambah rincian pekerjaan" class="ml-auto inline-flex cursor-pointer list-none items-center gap-1.5 rounded-lg bg-orange-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-orange-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600">
                                                            <span aria-hidden="true" class="text-base leading-none">+</span>
                                                            Rincian
                                                        </summary>
                                                        <form
                                                            method="POST"
                                                            action="{{ route('admin.property-construction-stages.items.store', [$property, $stage]) }}"
                                                            class="mt-3 grid w-[min(80vw,32rem)] gap-3 rounded-xl border border-orange-100 bg-orange-50/70 p-4 text-left shadow-sm sm:grid-cols-2 dark:border-orange-950 dark:bg-zinc-800"
                                                        >
                                                            @csrf
                                                            <input type="hidden" name="order" value="{{ $stage->items->max('order') + 1 }}">
                                                            <div class="sm:col-span-2">
                                                                <label for="item-name-{{ $stage->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Rincian pekerjaan</label>
                                                                <input id="item-name-{{ $stage->id }}" name="name" required maxlength="255" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                                            </div>
                                                            <div>
                                                                <label for="item-weight-{{ $stage->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Bobot (%)</label>
                                                                <input id="item-weight-{{ $stage->id }}" type="number" name="weight" required min="0" max="{{ number_format($remainingDetailWeight, 2, '.', '') }}" step="0.01" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                                            </div>
                                                            <p class="self-end text-xs text-slate-500 dark:text-zinc-400">Sisa bobot: {{ number_format($remainingDetailWeight, 2) }}%</p>
                                                            <div class="sm:col-span-2">
                                                                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 dark:bg-white dark:text-slate-900 dark:hover:bg-zinc-200">
                                                                    Simpan Rincian
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </details>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                                                        <span aria-hidden="true">✓</span>
                                                        Bobot terpenuhi
                                                    </span>
                                                @endif
                                                </div>
                                            </td>
                                        @endif
                                    </tr>

                                    @forelse($stage->items as $item)
                                        <tr class="group/item bg-white transition-colors hover:bg-orange-50 dark:bg-zinc-900 dark:hover:bg-orange-950/30">
                                            <td class="px-4 py-3 text-center text-slate-500 dark:text-zinc-400">{{ $loop->iteration }}</td>
                                            <td class="px-4 py-3 pl-8 font-medium text-slate-800 transition-colors group-hover/item:text-orange-950 dark:text-zinc-200 dark:group-hover/item:text-orange-100">{{ $item->name }}</td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right text-slate-700 transition-colors group-hover/item:text-orange-900 dark:text-zinc-300 dark:group-hover/item:text-orange-100">
                                                <span class="rounded-md bg-slate-100 px-2.5 py-1 font-medium transition-colors group-hover/item:bg-orange-100 dark:bg-zinc-800 dark:group-hover/item:bg-orange-900/50">
                                                    {{ number_format((float) $item->weight, 2) }}%
                                                </span>
                                            </td>
                                            @if($canManageStages)
                                                <td class="px-4 py-3 text-right">
                                                    <details>
                                                        <summary class="inline-flex cursor-pointer list-none rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-950 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-orange-950/50 dark:hover:text-orange-100">
                                                            Edit Rincian
                                                        </summary>
                                                        <form
                                                            method="POST"
                                                            action="{{ route('admin.property-construction-stages.items.update', [$property, $stage, $item]) }}"
                                                            class="mt-3 grid min-w-72 gap-3 rounded-xl border border-slate-200 bg-white p-4 text-left shadow-lg sm:min-w-96 sm:grid-cols-2 dark:border-zinc-700 dark:bg-zinc-900"
                                                        >
                                                            @csrf
                                                            @method('PUT')
                                                            <input type="hidden" name="order" value="{{ $item->order }}">
                                                            <div class="sm:col-span-2">
                                                                <label for="edit-item-name-{{ $item->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Rincian pekerjaan</label>
                                                                <input id="edit-item-name-{{ $item->id }}" name="name" required maxlength="255" value="{{ $item->name }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                                            </div>
                                                            <div>
                                                                <label for="edit-item-weight-{{ $item->id }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Bobot (%)</label>
                                                                <input id="edit-item-weight-{{ $item->id }}" type="number" name="weight" required min="0" max="{{ number_format((float) $item->weight + $remainingDetailWeight, 2, '.', '') }}" step="0.01" value="{{ $item->weight }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                                            </div>
                                                            <div class="sm:col-span-2">
                                                                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 dark:bg-white dark:text-slate-900 dark:hover:bg-zinc-200">
                                                                    Simpan Rincian
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </details>
                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.property-construction-stages.items.destroy', [$property, $stage, $item]) }}"
                                                        class="mt-2"
                                                        onsubmit="return confirm('Hapus rincian pekerjaan ini?')"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" aria-label="Hapus rincian {{ $item->name }}" title="Hapus rincian" class="inline-flex size-8 items-center justify-center rounded-full border border-red-200 bg-white text-lg font-semibold leading-none text-red-700 transition hover:bg-red-50 dark:border-red-900 dark:bg-zinc-900 dark:text-red-300 dark:hover:bg-red-950/40">
                                                            -
                                                        </button>
                                                    </form>
                                                </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ $canManageStages ? 4 : 3 }}" class="px-4 py-4 pl-8 text-sm text-slate-500 dark:text-zinc-400">
                                                Belum ada rincian pekerjaan pada kelompok ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                @empty
                                    <tr>
                                        <td colspan="{{ $canManageStages ? 4 : 3 }}" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-zinc-400">
                                            Belum ada kelompok pekerjaan untuk perumahan ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if($property->constructionStages->isNotEmpty())
                                <tfoot class="border-t-2 border-slate-200 bg-slate-50 font-semibold dark:border-zinc-600 dark:bg-zinc-800">
                                    <tr>
                                        <td colspan="2" class="px-4 py-4 text-right text-slate-900 dark:text-white">Total Bobot</td>
                                        <td class="whitespace-nowrap px-4 py-4 text-right text-orange-800 dark:text-orange-200">
                                            {{ number_format((float) $totalStageWeight, 2) }}%
                                        </td>
                                        @if($canManageStages)
                                            <td></td>
                                        @endif
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>

                </section>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Belum ada perumahan</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Tambahkan perumahan terlebih dahulu sebelum mengatur tahapannya.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-layouts::app>
