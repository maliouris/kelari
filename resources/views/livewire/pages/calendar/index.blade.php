<div class="space-y-4">
    <h1 class="text-2xl font-extrabold">Calendar</h1>

    <div class="flex flex-wrap gap-3 text-sm" aria-label="Legend">
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-error"></span> Expired</span>
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-warning"></span> This week</span>
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-success"></span> Later</span>
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-accent"></span> Reminder</span>
    </div>

    {{-- wire:ignore: Livewire must never touch Schedule-X's DOM. --}}
    <div id="kelari-calendar" wire:ignore x-data x-init="window.initKelariCalendar($wire, $el)"
         data-calendars='@json($this->calendars())' style="min-height: 28rem"></div>

    <x-mary-modal wire:model="showSheet" title="{{ $selected?->name }}" class="modal-bottom sm:modal-middle">
        @if ($selected)
            <div class="space-y-2">
                <p><span class="font-semibold">{{ $selected->expiryLabel() }}</span> · {{ $selected->expires_on->format('j M Y') }}</p>
                @if ($selected->category)<p>Category: {{ $selected->category->name }}</p>@endif
                @if ($selected->location)<p>Location: {{ $selected->location->name }}</p>@endif
                <p>Quantity: {{ $selected->quantity }}</p>
            </div>
            <div class="flex gap-2 mt-4">
                <button type="button" class="btn btn-ghost flex-1" wire:click="$set('showSheet', false)">Close</button>
                <a href="{{ route('products.edit', $selected) }}" wire:navigate class="btn btn-primary flex-1">Open product</a>
            </div>
        @endif
    </x-mary-modal>
</div>
