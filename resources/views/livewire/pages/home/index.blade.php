<div class="space-y-6" wire:poll.60s>
    <x-notification-permission-banner :status="$permissionStatus" />

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold">What's in your home</h1>
            <p class="text-base-content/70">{{ $total }} {{ Str::plural('product', $total) }} stored</p>
        </div>
        <a href="{{ route('products.create') }}" wire:navigate class="btn btn-primary btn-sm" aria-label="Add product">
            <x-mary-icon name="o-plus" class="w-5 h-5" /> Add
        </a>
    </div>

    @if ($total === 0)
        <div class="card bg-base-100 shadow-sm">
            <div class="card-body items-center text-center">
                <x-mary-icon name="o-archive-box" class="w-12 h-12 text-primary" />
                <p class="font-semibold">Nothing stored yet</p>
                <p class="text-base-content/70">Add your first product to start tracking expiry dates.</p>
                <a href="{{ route('products.create') }}" wire:navigate class="btn btn-primary mt-2">Add product</a>
            </div>
        </div>
    @endif

    @foreach ([
        ['title' => 'Expired', 'items' => $expired, 'tone' => 'text-error'],
        ['title' => 'Expiring this week', 'items' => $soon, 'tone' => 'text-warning'],
        ['title' => 'Later', 'items' => $later, 'tone' => 'text-success'],
    ] as $group)
        @if ($group['items']->isNotEmpty())
            <section aria-label="{{ $group['title'] }}" class="space-y-2">
                <h2 class="font-bold {{ $group['tone'] }}">{{ $group['title'] }} <span class="text-base-content/70 font-normal">({{ $group['items']->count() }})</span></h2>
                @foreach ($group['items'] as $product)
                    <x-product-card :product="$product" wire:key="home-{{ $product->id }}" />
                @endforeach
            </section>
        @endif
    @endforeach
</div>
