<?php

namespace Tests\Feature;

use App\Livewire\Pages\Product\Create;
use App\Livewire\Pages\Product\Edit;
use App\Livewire\Pages\Product\Index;
use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\ReminderRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_product_can_be_created_with_new_category_and_location(): void
    {
        Livewire::test(Create::class)
            ->set('name', 'Milk')
            ->set('expiresOn', now()->addDays(10)->toDateString())
            ->set('newCategory', 'Dairy')
            ->set('newLocation', 'Fridge')
            ->set('quantity', 2)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('products.index'));

        $product = Product::firstOrFail();
        $this->assertSame('Dairy', $product->category->name);
        $this->assertSame('Fridge', $product->location->name);
        $this->assertSame(2, $product->quantity);
    }

    public function test_typing_an_existing_name_reuses_it_case_insensitively(): void
    {
        Category::create(['name' => 'Dairy']);

        Livewire::test(Create::class)
            ->set('name', 'Milk')
            ->set('newCategory', 'dairy')
            ->call('save');

        $this->assertSame(1, Category::count());
        $this->assertNotNull(Product::first()->category_id);
    }

    public function test_validation_requires_name_and_a_valid_date(): void
    {
        Livewire::test(Create::class)
            ->set('name', '')
            ->set('expiresOn', 'nope')
            ->call('save')
            ->assertHasErrors(['name', 'expiresOn']);

        $this->assertSame(0, Product::count());
    }

    public function test_custom_reminders_are_saved_and_scheduled(): void
    {
        $rule = ReminderRule::where('days_before', 1)->first();

        Livewire::test(Create::class)
            ->set('name', 'Milk')
            ->set('expiresOn', now()->addDays(10)->toDateString())
            ->set('reminderMode', 'custom')
            ->call('toggleRule', $rule->id)
            ->call('save');

        $product = Product::first();
        $this->assertSame([$rule->id], $product->reminderRules->pluck('id')->all());
        $this->assertCount(1, $product->scheduled_notification_keys);
    }

    public function test_a_product_can_be_edited_consumed_restored_and_deleted(): void
    {
        $product = Product::create(['name' => 'Milk', 'expires_on' => now()->addDays(10)]);

        Livewire::test(Edit::class, ['product' => $product])
            ->assertSet('name', 'Milk')
            ->set('name', 'Oat milk')
            ->call('update');
        $this->assertSame('Oat milk', $product->fresh()->name);

        Livewire::test(Edit::class, ['product' => $product])->call('consume');
        $this->assertTrue($product->fresh()->isConsumed());

        Livewire::test(Edit::class, ['product' => $product->fresh()])->call('restore');
        $this->assertFalse($product->fresh()->isConsumed());

        Livewire::test(Edit::class, ['product' => $product])->call('promptDelete')->call('confirmDelete');
        $this->assertSame(0, Product::count());
    }

    public function test_index_filters_by_category_location_search_and_consumed(): void
    {
        $dairy = Category::create(['name' => 'Dairy']);
        $fridge = Location::create(['name' => 'Fridge']);
        Product::create(['name' => 'Milk', 'expires_on' => now()->addDays(3), 'category_id' => $dairy->id, 'location_id' => $fridge->id]);
        Product::create(['name' => 'Beans', 'expires_on' => now()->addDays(30)]);
        Product::create(['name' => 'Eaten', 'expires_on' => now()->addDays(30), 'consumed_at' => now()]);

        Livewire::test(Index::class)
            ->assertSee('Milk')->assertSee('Beans')->assertDontSee('Eaten')
            ->call('toggleCategory', $dairy->id)->assertSee('Milk')->assertDontSee('Beans')
            ->call('toggleCategory', $dairy->id)->call('toggleLocation', $fridge->id)->assertDontSee('Beans')
            ->call('toggleLocation', $fridge->id)->set('search', 'bea')->assertSee('Beans')->assertDontSee('Milk')
            ->set('search', '')->call('toggleConsumed')->assertSee('Eaten');
    }
}
