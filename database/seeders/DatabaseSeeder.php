<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Optional demo data for local development (`php artisan db:seed`).
 * The default reminder rules and message are created by a migration so they
 * also exist on the device, where no seeder is ever run.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $dairy = Category::firstOrCreate(['name' => 'Dairy']);
        $canned = Category::firstOrCreate(['name' => 'Canned']);
        $fridge = Location::firstOrCreate(['name' => 'Fridge']);
        $pantry = Location::firstOrCreate(['name' => 'Pantry']);

        Product::create(['name' => 'Milk', 'expires_on' => now()->addDays(3), 'category_id' => $dairy->id, 'location_id' => $fridge->id]);
        Product::create(['name' => 'Yogurt', 'expires_on' => now()->addDays(12), 'category_id' => $dairy->id, 'location_id' => $fridge->id]);
        Product::create(['name' => 'Tomato sauce', 'expires_on' => now()->addMonths(8), 'category_id' => $canned->id, 'location_id' => $pantry->id, 'quantity' => 3]);
    }
}
