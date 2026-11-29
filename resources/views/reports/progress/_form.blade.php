<div>
    <div>
        <label for="report_date" class="mb-2 block text-sm font-medium">Tanggal Pembuatan Laporan</label>
        <input id="report_date" type="date" name="report_date" value="{{ old('report_date', $progressReport?->report_date?->format('Y-m-d') ?? now()->toDateString()) }}" required class="w-full rounded-lg border border-zinc-300 px-3 py-2">
        @error('report_date')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
</div>

<div>
    <label for="title" class="mb-2 block text-sm font-medium">Judul</label>
    <input id="title" name="title" value="{{ old('title', $progressReport?->title) }}" required class="w-full rounded-lg border border-zinc-300 px-3 py-2">
    @error('title')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>

@if($isConstructionReport)
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="property_id" class="mb-2 block text-sm font-medium">Perumahan</label>
            <select id="property_id" name="property_id" data-property-select required class="w-full rounded-lg border border-zinc-300 px-3 py-2">
                <option value="">Pilih perumahan</option>
                @foreach($properties as $property)
                    <option value="{{ $property->id }}" @selected(old('property_id', $progressReport?->property_id) == $property->id)>{{ $property->name }}</option>
                @endforeach
            </select>
            @error('property_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="lot_id" class="mb-2 block text-sm font-medium">Blok / Kavling</label>
            <select id="lot_id" name="lot_id" data-lot-select required disabled class="w-full rounded-lg border border-zinc-300 px-3 py-2">
                <option value="">Pilih kavling</option>
                @foreach($lots as $lot)
                    <option value="{{ $lot->id }}" data-property-id="{{ $lot->block->property_id }}" @selected(old('lot_id', $progressReport?->lot_id) == $lot->id)>
                        {{ $lot->block->name }}/{{ $lot->lot_number }}
                    </option>
                @endforeach
            </select>
            @error('lot_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

@endif

<div>
    <label for="content" class="mb-2 block text-sm font-medium">Isi Laporan</label>
    <textarea id="content" name="content" rows="8" class="w-full rounded-lg border border-zinc-300 px-3 py-2">{{ old('content', $progressReport?->content) }}</textarea>
    @error('content')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
