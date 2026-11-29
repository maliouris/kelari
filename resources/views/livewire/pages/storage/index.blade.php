<div class="space-y-6">
    <h1 class="text-2xl font-extrabold">Storage</h1>

    @foreach ([
        ['type' => 'location', 'title' => 'Locations', 'icon' => 'o-map-pin', 'items' => $locations, 'model' => 'newLocation', 'add' => 'addLocation', 'placeholder' => 'e.g. Fridge, Pantry, Freezer'],
        ['type' => 'category', 'title' => 'Categories', 'icon' => 'o-tag', 'items' => $categories, 'model' => 'newCategory', 'add' => 'addCategory', 'placeholder' => 'e.g. Dairy, Canned, Spices'],
    ] as $section)
        <section class="card bg-base-100 shadow-sm" aria-label="{{ $section['title'] }}">
            <div class="card-body p-4 gap-3">
                <h2 class="font-bold flex items-center gap-2"><x-mary-icon :name="$section['icon']" class="w-5 h-5 text-primary" />{{ $section['title'] }}</h2>

                <form wire:submit="{{ $section['add'] }}" class="flex gap-2 items-start">
                    <div class="flex-1"><x-mary-input wire:model="{{ $section['model'] }}" placeholder="{{ $section['placeholder'] }}" aria-label="New {{ $section['type'] }} name" /></div>
                    <button type="submit" class="btn btn-primary" aria-label="Add {{ $section['type'] }}"><x-mary-icon name="o-plus" class="w-5 h-5" /></button>
                </form>

                <ul class="divide-y divide-base-300">
                    @forelse ($section['items'] as $item)
                        <li class="flex items-center gap-2 py-2" wire:key="{{ $section['type'] }}-{{ $item->id }}">
                            <button type="button" class="flex-1 text-left min-h-10" wire:click="openEdit('{{ $section['type'] }}', {{ $item->id }})" aria-label="Rename {{ $item->name }}">
                                <span class="font-semibold">{{ $item->name }}</span>
                                <span class="text-sm text-base-content/70"> · {{ $item->products_count }} {{ Str::plural('product', $item->products_count) }}</span>
                            </button>
                            <button type="button" class="btn btn-ghost btn-sm text-error" wire:click="promptDelete('{{ $section['type'] }}', {{ $item->id }})" aria-label="Delete {{ $item->name }}"><x-mary-icon name="o-trash" class="w-5 h-5" /></button>
                        </li>
                    @empty
                        <li class="py-2 text-base-content/70">None yet.</li>
                    @endforelse
                </ul>
            </div>
        </section>
    @endforeach

    <x-mary-modal wire:model="showEditModal" title="Rename" persistent>
        <form wire:submit="saveEdit" class="space-y-4">
            <x-mary-input label="Name" wire:model="editName" />
            <div class="flex gap-2">
                <button type="button" class="btn btn-ghost flex-1" wire:click="$set('showEditModal', false)">Cancel</button>
                <button type="submit" class="btn btn-primary flex-1" wire:loading.attr="disabled">Save</button>
            </div>
        </form>
    </x-mary-modal>

    <x-confirm-delete :show="$showDeleteModal" title="Delete {{ $type }}?" cancel="cancelDelete" confirm="confirmDelete"
        message="{{ $deleting ? '“'.$deleting->name.'” will be removed from '.$deleting->products()->count().' '.Str::plural('product', $deleting->products()->count()).'. The products themselves are kept.' : '' }}" />
</div>
