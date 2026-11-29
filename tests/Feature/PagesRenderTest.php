<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_renders(): void
    {
        $product = Product::create(['name' => 'Milk', 'expires_on' => now()->addDays(3)]);

        foreach (['/', '/products', '/products/add', "/products/{$product->id}/edit", '/calendar', '/reminders', '/storage'] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_home_groups_products_by_expiry(): void
    {
        Product::create(['name' => 'Old yogurt', 'expires_on' => now()->subDays(2)]);
        Product::create(['name' => 'Fresh milk', 'expires_on' => now()->addDays(3)]);
        Product::create(['name' => 'Canned beans', 'expires_on' => now()->addMonths(6)]);
        Product::create(['name' => 'Eaten cheese', 'expires_on' => now()->addDays(3), 'consumed_at' => now()]);

        $this->get('/')
            ->assertSeeInOrder(['Expired', 'Old yogurt', 'Expiring this week', 'Fresh milk', 'Later', 'Canned beans'])
            ->assertDontSee('Eaten cheese');
    }
}
