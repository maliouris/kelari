@props(['product'])

{{-- One product row. The whole card opens the edit page (role=link + Enter key for a11y). --}}
<div
    role="link" tabindex="0"
    class="card bg-base-100 shadow-sm cursor-pointer active:bg-base-200 transition-colors expiry-bar expiry-{{ $product->isConsumed() ? 'none' : $product->expiryStatus() }}"
    @click="Livewire.navigate('{{ route('products.edit', $product) }}')"
    @keydown.enter.self="Livewire.navigate('{{ route('products.edit', $product) }}')"
>
    <div class="card-body p-4 gap-1">
        <div class="flex items-start justify-between gap-2">
            <h3 class="font-bold text-lg leading-tight {{ $product->isConsumed() ? 'line-through opacity-60' : '' }}">{{ $product->name }}@if ($product->quantity > 1) <span class="text-base-content/70 font-normal">×{{ $product->quantity }}</span>@endif</h3>
            @unless ($product->isConsumed())
                <span @class([
                    'badge shrink-0',
                    'badge-error' => $product->expiryStatus() === 'expired',
                    'badge-warning' => $product->expiryStatus() === 'soon',
                    'badge-success badge-soft' => $product->expiryStatus() === 'ok',
                ])>{{ $product->expiryLabel() }}</span>
            @else
                <span class="badge badge-ghost shrink-0">Used up</span>
            @endunless
        </div>
        <p class="text-sm text-base-content/70">{{ $product->expires_on->format('j M Y') }}</p>
        @if ($product->category || $product->location)
            <div class="flex flex-wrap gap-1 mt-1">
                @if ($product->category)<span class="badge badge-outline badge-sm">{{ $product->category->name }}</span>@endif
                @if ($product->location)<span class="badge badge-outline badge-sm"><x-mary-icon name="o-map-pin" class="w-3 h-3 mr-1" />{{ $product->location->name }}</span>@endif
            </div>
        @endif
    </div>
</div>
