<x-layouts::app :title="__('Tahapan Pembangunan')">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">Tahapan Pembangunan</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                @if($canManageStages)
                    Atur urutan, uraian, dan bobot sambil melihat pratinjau tabel laporan. Total bobot idealnya 100%.
                @else
                    Lihat uraian tahapan dan bobot pekerjaan yang digunakan untuk menghitung progress pembangunan.
                @endif
            </p>
        </div>

        @if(session('success'))
            <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700 dark:bg-green-900/30 dark:text-green-300">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-900/30 dark:text-red-300">
                <ul class="list-inside list-disc">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-5 lg:grid-cols-2">
            @forelse($properties as $property)
                <section class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ $property->name }}</h2>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                            {{ $property->constructionStages->count() }} tahapan
                        </p>
                        @php($totalStageWeight = (float) $property->constructionStages->sum('max_progress'))
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                            Total bobot: {{ number_format($totalStageWeight, 2) }}%
                        </p>
                    </header>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-zinc-50 dark:bg-zinc-800">
                                <tr>
                                    <th class="w-16 px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-zinc-500">No</th>
                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-zinc-500">Uraian Pekerjaan</th>
                                    <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-zinc-500">% Bobot</th>
                                    @if($canManageStages)
                                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-zinc-500">Input</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse($property->constructionStages as $stage)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                                <td class="px-4 py-4 text-center font-medium text-zinc-500">{{ $stage->order }}</td>
                                <td class="min-w-64 px-4 py-4">
                                    <p class="font-semibold text-zinc-900 dark:text-white">{{ $stage->name }}</p>
                                    @if($stage->description)
                                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $stage->description }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-semibold text-zinc-900 dark:text-white">
                                    {{ number_format((float) $stage->max_progress, 2) }}%
                                </td>
                                @if($canManageStages)
                                <td class="px-4 py-4 text-right">
                                    <details>
                                        <summary class="inline-flex cursor-pointer list-none rounded-lg border border-green-200 px-3 py-2 text-xs font-medium text-green-800 hover:bg-green-50 dark:border-green-900 dark:text-green-300 dark:hover:bg-green-900/20">
                                            Input / Edit
                                        </summary>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.property-construction-stages.update', [$property, $stage]) }}"
                                            class="mt-3 grid min-w-72 gap-3 rounded-lg bg-green-50/70 p-4 text-left sm:min-w-96 sm:grid-cols-2 dark:bg-zinc-800"
                                        >
                                            @csrf
                                            @method('PUT')
                                            <div>
                                                <label for="edit-stage-name-{{ $stage->id }}" class="mb-1.5 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Nama tahapan</label>
                                                <input id="edit-stage-name-{{ $stage->id }}" name="name" required maxlength="255" value="{{ $stage->name }}" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                            </div>
                                            <div>
                                                <label for="edit-stage-order-{{ $stage->id }}" class="mb-1.5 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Urutan</label>
                                                <input id="edit-stage-order-{{ $stage->id }}" type="number" name="order" required min="1" value="{{ $stage->order }}" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                            </div>
                                            <div>
                                                <label for="edit-stage-weight-{{ $stage->id }}" class="mb-1.5 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Bobot (%)</label>
                                                <input id="edit-stage-weight-{{ $stage->id }}" type="number" name="max_progress" required min="0" max="100" step="0.01" value="{{ $stage->max_progress }}" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label for="edit-stage-description-{{ $stage->id }}" class="mb-1.5 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Deskripsi (opsional)</label>
                                                <textarea id="edit-stage-description-{{ $stage->id }}" name="description" rows="2" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">{{ $stage->description }}</textarea>
                                            </div>
                                            <div class="sm:col-span-2">
                                                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                                    Simpan Perubahan
                                                </button>
                                            </div>
                                        </form>
                                    </details>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.property-construction-stages.destroy', [$property, $stage]) }}"
                                        class="mt-2"
                                        onsubmit="return confirm('Hapus tahapan ini beserta progress kavling terkait?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-900 dark:text-red-400 dark:hover:bg-red-900/20">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManageStages ? 4 : 3 }}" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">Belum ada tahapan untuk perumahan ini.</td>
                            </tr>
                        @endforelse
                            </tbody>
                            @if($property->constructionStages->isNotEmpty())
                                <tfoot class="border-t-2 border-zinc-300 bg-zinc-50 font-semibold dark:border-zinc-600 dark:bg-zinc-800">
                                    <tr>
                                        <td colspan="2" class="px-4 py-4 text-right text-zinc-900 dark:text-white">Total</td>
                                        <td class="whitespace-nowrap px-4 py-4 text-right text-zinc-900 dark:text-white">
                                            {{ number_format($totalStageWeight, 2) }}%
                                        </td>
                                        @if($canManageStages)
                                            <td></td>
                                        @endif
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>

                    @if($canManageStages)
                    <div class="border-t border-zinc-200 p-5 dark:border-zinc-700">
                        <form
                            method="POST"
                            action="{{ route('admin.property-construction-stages.store', $property) }}"
                            class="grid gap-3 rounded-lg bg-green-50/70 p-4 sm:grid-cols-2 dark:bg-zinc-800"
                        >
                                @csrf
                                <h3 class="text-sm font-semibold text-zinc-900 sm:col-span-2 dark:text-white">
                                    Tambah Tahapan
                                </h3>
                                <div>
                                    <label for="stage-name-{{ $property->id }}" class="mb-1.5 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Nama tahapan</label>
                                    <input id="stage-name-{{ $property->id }}" name="name" required maxlength="255" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                </div>
                                <div>
                                    <label for="stage-order-{{ $property->id }}" class="mb-1.5 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Urutan</label>
                                    <input id="stage-order-{{ $property->id }}" type="number" name="order" required min="1" value="{{ $property->constructionStages->max('order') + 1 }}" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                </div>
                                <div>
                                    <label for="stage-weight-{{ $property->id }}" class="mb-1.5 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Bobot (%)</label>
                                    <input id="stage-weight-{{ $property->id }}" type="number" name="max_progress" required min="0" max="100" step="0.01" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="stage-description-{{ $property->id }}" class="mb-1.5 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Deskripsi (opsional)</label>
                                    <textarea id="stage-description-{{ $property->id }}" name="description" rows="2" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"></textarea>
                                </div>
                                <div class="sm:col-span-2">
                                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                        Tambah Tahapan
                                    </button>
                                </div>
                        </form>
                    </div>
                    @endif
                </section>
            @empty
                <div class="rounded-xl border border-dashed border-zinc-300 bg-white px-6 py-16 text-center dark:border-zinc-700 dark:bg-zinc-900">
                    <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Belum ada perumahan</h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Tambahkan perumahan terlebih dahulu sebelum mengatur tahapannya.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-layouts::app>
