@props([
    'sidebar' => false,
])

@php($appName = config('app.name') === 'Laravel' ? 'Sigmaland Property by PT Mulia Berkah Berdaya' : config('app.name'))
@php($logoPath = file_exists(public_path('images/sigmaland-property-logo.png'))
    ? 'images/sigmaland-property-logo.png'
    : null)

@if($sidebar)
    <flux:sidebar.brand :name="$appName" {{ $attributes }}>
        <x-slot name="logo" class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-md bg-[#F9F0E4] text-[#013F18]">
            @if($logoPath)
                <img src="{{ asset($logoPath) }}" alt="Sigmaland Property by PT Mulia Berkah Berdaya" class="size-12 object-contain object-center">
            @else
                <flux:icon name="building-office-2" class="size-6" />
            @endif
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand :name="$appName" {{ $attributes }}>
        <x-slot name="logo" class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-md bg-[#F9F0E4] text-[#013F18]">
            @if($logoPath)
                <img src="{{ asset($logoPath) }}" alt="Sigmaland Property by PT Mulia Berkah Berdaya" class="size-12 object-contain object-center">
            @else
                <flux:icon name="building-office-2" class="size-6" />
            @endif
        </x-slot>
    </flux:brand>
@endif
