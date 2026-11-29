<?php

namespace App\Livewire\Pages\Home;

use App\Livewire\Concerns\HandlesNotificationPermission;
use App\Models\Product;
use Illuminate\Support\Collection;
use Livewire\Component;

class Index extends Component
{
    use HandlesNotificationPermission;

    /** @return Collection<int, Product> */
    private function active(): Collection
    {
        return Product::query()->active()->with(['category', 'location'])->orderBy('expires_on')->orderBy('name')->get();
    }

    public function render()
    {
        $active = $this->active();

        return view('livewire.pages.home.index', [
            'expired' => $active->filter(fn (Product $p) => $p->expiryStatus() === 'expired'),
            'soon' => $active->filter(fn (Product $p) => $p->expiryStatus() === 'soon'),
            'later' => $active->filter(fn (Product $p) => $p->expiryStatus() === 'ok')->take(5),
            'total' => $active->count(),
        ])->layout('layouts::app');
    }
}
