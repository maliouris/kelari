<?php

namespace App\Livewire\Pages\Product;

use App\Livewire\Concerns\ManagesProductForm;
use App\Models\Product;
use Livewire\Component;
use Mary\Traits\Toast;

class Create extends Component
{
    use ManagesProductForm;
    use Toast;

    public function mount(): void
    {
        $this->expiresOn = today()->addDays(7)->toDateString();
    }

    public function save()
    {
        $this->validateForm();

        $product = Product::create($this->formData());
        $this->syncRulesAndReschedule($product);

        $this->success('Product added');

        return $this->redirectRoute('products.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.product.create', $this->formViewData())->layout('layouts::app');
    }
}
