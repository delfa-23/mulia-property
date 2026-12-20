<x-layouts::app :title="'Edit Kavling ' . $lot->lot_number">

    <div class="mx-auto max-w-3xl space-y-6">

        <div>
            <a
                href="{{ $backUrl ?? route($routePrefix.'.blocks.lots.index', [$property, $block]) }}"
                class="text-sm font-medium text-gray-500 hover:text-gray-700"
            >
                ← Kembali ke Kavling
            </a>

            <h1 class="mt-2 text-2xl font-bold text-gray-900">
                Edit Kavling {{ $lot->lot_number }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $property->name }} — {{ $block->name }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

            <form
                method="POST"
                action="{{ $updateUrl ?? route($routePrefix.'.blocks.lots.update', [$property, $block, $lot]) }}"
                class="space-y-5"
            >
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-gray-700">
                        Nomor Kavling
                    </label>

                    <div class="mt-1 flex overflow-hidden rounded-lg border border-gray-300 focus-within:border-blue-500 focus-within:ring-1 focus-within:ring-blue-500">
                        <span class="inline-flex items-center border-r border-gray-300 bg-gray-50 px-3 text-sm text-gray-600">
                            {{ $block->name }}-
                        </span>
                        <input
                            type="text"
                            name="lot_number"
                            value="{{ $lotNumberSuffix }}"
                            inputmode="numeric"
                            pattern="[0-9]+"
                            required
                            class="block min-w-0 flex-1 border-0 focus:ring-0"
                        >
                    </div>

                    @error('lot_number')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">
                        Harga Rumah (Rp)
                    </label>

                    <input
                        type="text"
                        name="house_price"
                        value="{{ old('house_price', $lot->house_price) }}"
                        inputmode="numeric"
                        data-currency-input
                        data-currency-min="0"
                        data-currency-step="1000"
                        required
                        class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                    >

                    @error('house_price')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm font-medium text-gray-700">
                        Luas Tanah (m²)
                        <input type="number" name="land_area" value="{{ old('land_area', $lot->land_area) }}" min="0" max="999999.99" step="0.01" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        @error('land_area')
                            <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="block text-sm font-medium text-gray-700">
                        Luas Bangunan (m²)
                        <input type="number" name="building_area" value="{{ old('building_area', $lot->building_area) }}" min="0" max="999999.99" step="0.01" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        @error('building_area')
                            <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="block text-sm font-medium text-gray-700">
                        Kamar Tidur
                        <input type="number" name="bedrooms" value="{{ old('bedrooms', $lot->bedrooms) }}" min="0" max="255" step="1" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        @error('bedrooms')
                            <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="block text-sm font-medium text-gray-700">
                        Kamar Mandi
                        <input type="number" name="bathrooms" value="{{ old('bathrooms', $lot->bathrooms) }}" min="0" max="255" step="1" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        @error('bathrooms')
                            <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </label>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">
                        Status
                    </label>
                    @if(in_array($lot->status, ['finish', 'cancelled'], true))
                        <input type="hidden" name="status" value="{{ $lot->status }}">
                    @endif

                    <select
                        @if(! in_array($lot->status, ['finish', 'cancelled'], true))
                            name="status"
                        @else
                            disabled
                        @endif
                        required
                        class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                    >
                        @if(in_array($lot->status, ['finish', 'cancelled'], true))
                            <option value="{{ $lot->status }}" selected>
                                {{ $lot->status === 'finish' ? 'Finish / Terjual (status lama)' : 'Dibatalkan (status lama)' }}
                            </option>
                        @endif
                        <option value="available" @selected(old('status', $lot->status) === 'available')>
                            Tersedia
                        </option>
                        <option value="blocked" @selected(old('status', $lot->status) === 'blocked')>
                            Belum Boleh Dijual
                        </option>
                        <option value="booked" @selected(old('status', $lot->status) === 'booked')>
                            Booking
                        </option>
                        <option value="process" @selected(old('status', $lot->status) === 'process')>
                            Proses
                        </option>
                        <option value="akad" @selected(old('status', $lot->status) === 'akad')>
                            Akad
                        </option>
                    </select>

                    @error('status')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">
                        Catatan
                    </label>

                    <textarea
                        name="notes"
                        rows="4"
                        class="mt-1 block w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                    >{{ old('notes', $lot->notes) }}</textarea>

                    @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3 border-t border-gray-100 pt-5">

                    <a
                        href="{{ $backUrl ?? route($routePrefix.'.blocks.lots.index', [$property, $block]) }}"
                        class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                    >
                        Batal
                    </a>

                    <button
                        type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"
                    >
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>

    </div>

</x-layouts::app>