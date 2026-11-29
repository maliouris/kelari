<?php

namespace App\Livewire\Pages\Product;

use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    #[Url]
    public string $search = '';

    #[Url]
    public ?int $categoryId = null;

    #[Url]
    public ?int $locationId = null;

    #[Url]
    public bool $showConsumed = false;

    public int $limit = 20;

    public function toggleCategory(int $id): void
    {
        $this->categoryId = $this->categoryId === $id ? null : $id;
        $this->limit = 20;
    }

    public function toggleLocation(int $id): void
    {
        $this->locationId = $this->locationId === $id ? null : $id;
        $this->limit = 20;
    }

    public function toggleConsumed(): void
    {
        $this->showConsumed = ! $this->showConsumed;
        $this->limit = 20;
    }

    public function updatedSearch(): void
    {
        $this->limit = 20;
    }

    public function loadMore(): void
    {
        $this->limit += 20;
    }

    public function render()
    {
        // Fetch one extra row to know whether "Load more" is needed.
        $products = Product::query()
            ->with(['category', 'location'])
            ->when(! $this->showConsumed, fn ($q) => $q->active())
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
            ->when($this->locationId, fn ($q) => $q->where('location_id', $this->locationId))
            ->when(trim($this->search) !== '', fn ($q) => $q->where('name', 'like', '%'.trim($this->search).'%'))
            ->orderBy('expires_on')->orderBy('name')
            ->limit($this->limit + 1)
            ->get();

        return view('livewire.pages.product.index', [
            'products' => $products->take($this->limit),
            'hasMore' => $products->count() > $this->limit,
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ])->layout('layouts::app');
    }
}
