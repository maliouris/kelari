<?php

namespace App\Livewire\Pages\Product;

use App\Livewire\Concerns\ManagesProductForm;
use App\Models\Product;
use Livewire\Component;
use Mary\Traits\Toast;

class Edit extends Component
{
    use ManagesProductForm;
    use Toast;

    public Product $product;

    public bool $showDeleteModal = false;

    public function mount(Product $product): void
    {
        $this->product = $product;
        $this->fillFromProduct($product);
    }

    public function update()
    {
        $this->validateForm();

        $this->product->update($this->formData());
        $this->syncRulesAndReschedule($this->product);

        $this->success('Product saved');

        return $this->redirectRoute('products.index', navigate: true);
    }

    /** Mark as used up / thrown away: hides it from the main list and cancels reminders. */
    public function consume()
    {
        $this->product->update(['consumed_at' => now()]);

        $this->success('Marked as used up');

        return $this->redirectRoute('products.index', navigate: true);
    }

    public function restore(): void
    {
        $this->product->update(['consumed_at' => null]);

        $this->success('Product restored');
    }

    public function promptDelete(): void
    {
        $this->showDeleteModal = true;
    }

    public function confirmDelete()
    {
        // Eloquent delete so ProductObserver::deleted cancels the OS alarms.
        $this->product->delete();

        $this->success('Product deleted');

        return $this->redirectRoute('products.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.product.edit', $this->formViewData())->layout('layouts::app');
    }
}
