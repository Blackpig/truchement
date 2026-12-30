@php
    use BlackpigCreatif\Truchement\Filament\Alpine;
    use BlackpigCreatif\Truchement\Locales;
@endphp

{{-- The same button and menu PageLocaleSwitcher renders in a page header, for places without one. --}}
<x-filament::dropdown placement="bottom-start" teleport {{ $attributes }}>
    <x-slot name="trigger">
        <x-filament::button
            color="gray"
            icon="heroicon-m-language"
            outlined
        >
            {{ __('truchement::truchement.editing_language') }}
        </x-filament::button>
    </x-slot>

    <x-filament::dropdown.list>
        @foreach (Locales::all() as $code => $label)
            <x-filament::dropdown.list.item
                x-on:click="{{ Alpine::setPageLocale($code) }}"
            >
                {{ $label }}
            </x-filament::dropdown.list.item>
        @endforeach
    </x-filament::dropdown.list>
</x-filament::dropdown>
