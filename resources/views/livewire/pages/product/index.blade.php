<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-extrabold">Products</h1>
        <a href="{{ route('products.create') }}" wire:navigate class="btn btn-primary btn-sm" aria-label="Add product">
            <x-mary-icon name="o-plus" class="w-5 h-5" /> Add
        </a>
    </div>

    <x-mary-input wire:model.live.debounce.300ms="search" placeholder="Search products" icon="o-magnifying-glass" clearable />

    {{-- Filter chips: tapping the active chip clears it. --}}
    @if ($categories->isNotEmpty())
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter by category">
            @foreach ($categories as $category)
                <button type="button" wire:click="toggleCategory({{ $category->id }})" aria-pressed="{{ $categoryId === $category->id ? 'true' : 'false' }}"
                    class="btn btn-sm {{ $categoryId === $category->id ? 'btn-primary' : 'btn-outline' }}">{{ $category->name }}</button>
            @endforeach
        </div>
    @endif
    @if ($locations->isNotEmpty())
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter by location">
            @foreach ($locations as $location)
                <button type="button" wire:click="toggleLocation({{ $location->id }})" aria-pressed="{{ $locationId === $location->id ? 'true' : 'false' }}"
                    class="btn btn-sm {{ $locationId === $location->id ? 'btn-secondary' : 'btn-outline' }}">
                    <x-mary-icon name="o-map-pin" class="w-4 h-4" />{{ $location->name }}
                </button>
            @endforeach
        </div>
    @endif
    <label class="flex items-center gap-2 cursor-pointer w-fit">
        <input type="checkbox" class="toggle toggle-sm" wire:click="toggleConsumed" @checked($showConsumed) />
        <span>Show used up</span>
    </label>

    <div class="space-y-2">
        @forelse ($products as $product)
            <x-product-card :product="$product" wire:key="product-{{ $product->id }}" />
        @empty
            <div class="card bg-base-100"><div class="card-body items-center text-center text-base-content/70">No products match.</div></div>
        @endforelse
    </div>

    @if ($hasMore)
        <button type="button" class="btn btn-ghost w-full" wire:click="loadMore" wire:loading.attr="disabled">Load more</button>
    @endif
</div>
