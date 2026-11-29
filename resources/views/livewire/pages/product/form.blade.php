{{-- Shared product fields. Expects `$submit` (the Livewire action name). --}}
<form wire:submit="{{ $submit }}" class="space-y-5">
    <x-mary-input label="Name" wire:model="name" placeholder="e.g. Milk" autocomplete="off" />

    <x-mary-input label="Expires on" type="date" wire:model="expiresOn" />

    {{-- Category: tap a chip (tap again to clear) or type a new one. --}}
    <fieldset class="space-y-2">
        <legend class="label font-semibold">Category <span class="text-base-content/70 font-normal">(optional)</span></legend>
        <div class="flex flex-wrap gap-2">
            @foreach ($categories as $category)
                <button type="button" wire:click="toggleCategory({{ $category->id }})" aria-pressed="{{ $categoryId === $category->id && $newCategory === '' ? 'true' : 'false' }}"
                    class="btn btn-sm {{ $categoryId === $category->id && $newCategory === '' ? 'btn-primary' : 'btn-outline' }}">{{ $category->name }}</button>
            @endforeach
        </div>
        <x-mary-input wire:model.live.debounce.300ms="newCategory" placeholder="Or type a new category" aria-label="New category" />
    </fieldset>

    <fieldset class="space-y-2">
        <legend class="label font-semibold">Location <span class="text-base-content/70 font-normal">(optional)</span></legend>
        <div class="flex flex-wrap gap-2">
            @foreach ($locations as $location)
                <button type="button" wire:click="toggleLocation({{ $location->id }})" aria-pressed="{{ $locationId === $location->id && $newLocation === '' ? 'true' : 'false' }}"
                    class="btn btn-sm {{ $locationId === $location->id && $newLocation === '' ? 'btn-secondary' : 'btn-outline' }}">
                    <x-mary-icon name="o-map-pin" class="w-4 h-4" />{{ $location->name }}
                </button>
            @endforeach
        </div>
        <x-mary-input wire:model.live.debounce.300ms="newLocation" placeholder="Or type a new location" aria-label="New location" />
    </fieldset>

    <div class="space-y-2">
        <span class="label font-semibold">Quantity</span>
        <div class="flex items-center gap-3">
            <button type="button" class="btn btn-circle btn-outline" wire:click="decrementQuantity" aria-label="Decrease quantity">−</button>
            <span class="text-xl font-bold w-10 text-center" aria-live="polite">{{ $quantity }}</span>
            <button type="button" class="btn btn-circle btn-outline" wire:click="incrementQuantity" aria-label="Increase quantity">+</button>
        </div>
    </div>

    <x-mary-textarea label="Notes" wire:model="notes" placeholder="Optional" rows="2" />

    {{-- Reminders: default rules, a custom choice of rules, or none. --}}
    <fieldset class="space-y-2">
        <legend class="label font-semibold">Reminders</legend>
        <div class="join w-full">
            @foreach ($modes as $mode)
                <button type="button" wire:click="$set('reminderMode', '{{ $mode->value }}')" aria-pressed="{{ $reminderMode === $mode->value ? 'true' : 'false' }}"
                    class="btn join-item flex-1 {{ $reminderMode === $mode->value ? 'btn-primary' : 'btn-outline' }}">{{ $mode->label() }}</button>
            @endforeach
        </div>
        @if ($reminderMode === 'default')
            <p class="text-sm text-base-content/70">Uses your default reminders: {{ $rules->where('is_default', true)->where('enabled', true)->map->name->join(', ') ?: 'none set' }}.</p>
        @elseif ($reminderMode === 'custom')
            <div class="flex flex-wrap gap-2">
                @foreach ($rules as $rule)
                    <button type="button" wire:click="toggleRule({{ $rule->id }})" aria-pressed="{{ in_array($rule->id, $ruleIds, true) ? 'true' : 'false' }}"
                        class="btn btn-sm {{ in_array($rule->id, $ruleIds, true) ? 'btn-accent' : 'btn-outline' }}">{{ $rule->name }}</button>
                @endforeach
            </div>
            @if (empty($ruleIds))<p class="text-sm text-warning">Pick at least one reminder, or this product won't notify you.</p>@endif
        @else
            <p class="text-sm text-base-content/70">You won't be notified about this product.</p>
        @endif
    </fieldset>

    <div class="flex gap-2 pt-2">
        <a href="{{ route('products.index') }}" wire:navigate class="btn btn-ghost flex-1">Cancel</a>
        <button type="submit" class="btn btn-primary flex-1" wire:loading.attr="disabled" wire:target="{{ $submit }}">
            <span wire:loading wire:target="{{ $submit }}" class="loading loading-spinner loading-sm"></span> Save
        </button>
    </div>
</form>
