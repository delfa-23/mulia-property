<x-layouts::app :title="'Arsip Foto Progress ' . $lot->lot_number">
    <div class="space-y-6">
        <div>
            <a
                href="{{ route('pembangunan.progress.show', [$property, $block, $lot]) }}"
                class="text-sm font-medium text-zinc-500 hover:text-zinc-700"
            >
                ← Kembali ke Progress Kavling
            </a>
            <h1 class="mt-3 text-2xl font-bold text-zinc-900 dark:text-white">
                Arsip Foto Progress {{ $lot->lot_number }}
            </h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $property->name }} · {{ $block->name }}
            </p>
        </div>

        @if($photos->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 bg-white p-8 text-center dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-sm text-zinc-500">Belum ada foto di arsip kavling ini.</p>
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($photos as $photo)
                    <article class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                        <a
                            href="{{ $photo->photoUrl($property, $block, $lot) }}"
                            target="_blank"
                            rel="noopener"
                        >
                            <img
                                src="{{ $photo->photoUrl($property, $block, $lot) }}"
                                alt="Foto progress kavling {{ $lot->lot_number }} pada {{ $photo->captured_at->format('d/m/Y') }}"
                                class="h-52 w-full bg-zinc-100 object-cover dark:bg-zinc-800"
                            >
                        </a>
                        <dl class="space-y-2 p-4 text-sm">
                            <div class="flex justify-between gap-4">
                                <dt class="text-zinc-500">Progress saat foto</dt>
                                <dd class="font-semibold text-zinc-900 dark:text-white">
                                    {{ number_format((float) $photo->progress_percentage, 2) }}%
                                </dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-zinc-500">Tanggal foto</dt>
                                <dd class="text-right text-zinc-700 dark:text-zinc-300">
                                    {{ $photo->captured_at->format('d/m/Y H:i') }}
                                </dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-zinc-500">Diambil oleh</dt>
                                <dd class="text-right text-zinc-700 dark:text-zinc-300">
                                    {{ $photo->capturedBy?->name ?? '-' }}
                                </dd>
                            </div>
                        </dl>
                        <form
                            method="POST"
                            action="{{ route('pembangunan.progress.photos.destroy', [$property, $block, $lot, $photo]) }}"
                            class="px-4 pb-4"
                            onsubmit="return confirm('Hapus foto progress ini secara permanen?')"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                                Hapus Foto
                            </button>
                        </form>
                    </article>
                @endforeach
            </div>

            <div>{{ $photos->links() }}</div>
        @endif
    </div>
</x-layouts::app>
