<div class="space-y-4">
    <div class="flex items-center justify-between gap-2">
        <h1 class="text-2xl font-extrabold">Edit product</h1>
        <button type="button" class="btn btn-error btn-sm" wire:click="promptDelete" aria-label="Delete product"><x-mary-icon name="o-trash" class="w-5 h-5" /></button>
    </div>

    @if ($product->isConsumed())
        <div class="alert alert-info flex justify-between">
            <span>Used up on {{ $product->consumed_at->format('j M Y') }}. Reminders are off.</span>
            <button type="button" class="btn btn-sm" wire:click="restore">Restore</button>
        </div>
    @else
        <button type="button" class="btn btn-outline btn-success w-full" wire:click="consume" wire:loading.attr="disabled">
            <x-mary-icon name="o-check" class="w-5 h-5" /> Mark as used up
        </button>
    @endif

    @include('livewire.pages.product.form', ['submit' => 'update'])

    <x-confirm-delete :show="$showDeleteModal" title="Delete product?" message="This removes {{ $product->name }} and cancels its reminders." confirm="confirmDelete" />
</div>
