<?php

namespace App\Livewire\Pages\Storage;

use App\Models\Category;
use App\Models\Location;
use App\Services\ExpiryScheduler;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Mary\Traits\Toast;

/**
 * Manage categories and storage locations (plain names for now; the future
 * storage map will extend locations).
 */
class Index extends Component
{
    use Toast;

    public string $newCategory = '';

    public string $newLocation = '';

    public bool $showEditModal = false;

    public bool $showDeleteModal = false;

    /** category | location */
    public string $type = 'category';

    public ?int $itemId = null;

    public string $editName = '';

    public function addCategory(): void
    {
        $this->validate(['newCategory' => ['required', 'string', 'max:60', Rule::unique('categories', 'name')]]);

        Category::create(['name' => trim($this->newCategory)]);
        $this->reset('newCategory');
        $this->success('Category added');
    }

    public function addLocation(): void
    {
        $this->validate(['newLocation' => ['required', 'string', 'max:60', Rule::unique('locations', 'name')]]);

        Location::create(['name' => trim($this->newLocation)]);
        $this->reset('newLocation');
        $this->success('Location added');
    }

    public function openEdit(string $type, int $id): void
    {
        $this->type = $type;
        $this->itemId = $id;
        $this->editName = $this->model()->name;
        $this->resetValidation();
        $this->showEditModal = true;
    }

    public function saveEdit(): void
    {
        $table = $this->type === 'category' ? 'categories' : 'locations';
        $this->validate(['editName' => ['required', 'string', 'max:60', Rule::unique($table, 'name')->ignore($this->itemId)]]);

        $item = $this->model();
        $item->update(['name' => trim($this->editName)]);

        // Reminder text mentions the location name, so keep scheduled alarms in sync.
        if ($item instanceof Location) {
            app(ExpiryScheduler::class)->rescheduleProducts($item->products()->active()->get());
        }

        $this->showEditModal = false;
        $this->success('Saved');
    }

    public function promptDelete(string $type, int $id): void
    {
        $this->type = $type;
        $this->itemId = $id;
        $this->showDeleteModal = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
    }

    public function confirmDelete(): void
    {
        $item = $this->model();
        $products = $item instanceof Location ? $item->products()->active()->get() : collect();

        // Products keep existing; their category/location just becomes empty (nullOnDelete).
        $item->delete();

        app(ExpiryScheduler::class)->rescheduleProducts($products->map->fresh());

        $this->showDeleteModal = false;
        $this->success('Deleted');
    }

    private function model(): Category|Location
    {
        return $this->type === 'category' ? Category::findOrFail($this->itemId) : Location::findOrFail($this->itemId);
    }

    public function render()
    {
        return view('livewire.pages.storage.index', [
            'categories' => Category::withCount('products')->orderBy('name')->get(),
            'locations' => Location::withCount('products')->orderBy('name')->get(),
            'deleting' => $this->showDeleteModal ? $this->model() : null,
        ])->layout('layouts::app');
    }
}
