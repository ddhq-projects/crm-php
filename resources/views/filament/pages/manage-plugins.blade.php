<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Installed plugins</x-slot>

        <p class="text-sm text-gray-500">
            Plugins add events, filters, pages, widgets and routes without touching the core.
            Disabling a plugin removes its handlers and interface but keeps its data.
        </p>
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>
