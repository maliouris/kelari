<?php

namespace App\Livewire\Concerns;

use App\Enums\ReminderMode;
use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\ReminderRule;
use App\Services\ExpiryScheduler;
use Illuminate\Validation\Rule;

/**
 * State, toggles and validation shared by the product create/edit pages; the
 * fields live in the `product/form` partial so they are changed in one place.
 */
trait ManagesProductForm
{
    public string $name = '';

    public string $expiresOn = '';

    public ?int $categoryId = null;

    public ?int $locationId = null;

    public string $newCategory = '';

    public string $newLocation = '';

    public int $quantity = 1;

    public string $notes = '';

    public string $reminderMode = 'default';

    /** @var array<int, int> Rule ids used when reminderMode = custom. */
    public array $ruleIds = [];

    public function toggleCategory(int $id): void
    {
        $this->categoryId = $this->categoryId === $id ? null : $id;
        $this->newCategory = '';
    }

    public function toggleLocation(int $id): void
    {
        $this->locationId = $this->locationId === $id ? null : $id;
        $this->newLocation = '';
    }

    public function toggleRule(int $id): void
    {
        $this->ruleIds = in_array($id, $this->ruleIds, true)
            ? array_values(array_diff($this->ruleIds, [$id]))
            : [...$this->ruleIds, $id];
    }

    public function incrementQuantity(): void
    {
        $this->quantity = min(9999, $this->quantity + 1);
    }

    public function decrementQuantity(): void
    {
        $this->quantity = max(1, $this->quantity - 1);
    }

    /** @return array<string, mixed> */
    protected function validateForm(): array
    {
        return $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'expiresOn' => ['required', 'date'],
            'quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'newCategory' => ['nullable', 'string', 'max:60'],
            'newLocation' => ['nullable', 'string', 'max:60'],
            'reminderMode' => ['required', Rule::enum(ReminderMode::class)],
        ]);
    }

    /** A typed-in new category/location wins over the chip selection. */
    protected function resolveCategoryId(): ?int
    {
        $name = trim($this->newCategory);

        // `name` is NOCASE-unique, so firstOrCreate matches case-insensitively.
        return $name !== '' ? Category::firstOrCreate(['name' => $name])->id : $this->categoryId;
    }

    protected function resolveLocationId(): ?int
    {
        $name = trim($this->newLocation);

        return $name !== '' ? Location::firstOrCreate(['name' => $name])->id : $this->locationId;
    }

    /** @return array<string, mixed> */
    protected function formData(): array
    {
        return [
            'name' => trim($this->name),
            'expires_on' => $this->expiresOn,
            'category_id' => $this->resolveCategoryId(),
            'location_id' => $this->resolveLocationId(),
            'quantity' => $this->quantity,
            'notes' => blank($this->notes) ? null : trim($this->notes),
            'reminder_mode' => $this->reminderMode,
        ];
    }

    /**
     * The observer fires before the rule pivot is synced (and not at all when
     * only the pivot changed), so sync and reschedule explicitly afterwards.
     */
    protected function syncRulesAndReschedule(Product $product): void
    {
        $ids = $this->reminderMode === ReminderMode::Custom->value
            ? ReminderRule::whereIn('id', $this->ruleIds)->pluck('id')->all()
            : [];

        $product->reminderRules()->sync($ids);

        app(ExpiryScheduler::class)->rescheduleFor($product->fresh());
    }

    protected function fillFromProduct(Product $product): void
    {
        $this->name = $product->name;
        $this->expiresOn = $product->expires_on->toDateString();
        $this->categoryId = $product->category_id;
        $this->locationId = $product->location_id;
        $this->quantity = $product->quantity;
        $this->notes = (string) $product->notes;
        $this->reminderMode = $product->reminder_mode->value;
        $this->ruleIds = $product->reminderRules()->pluck('reminder_rules.id')->map(fn ($id) => (int) $id)->all();
    }

    /** @return array<string, mixed> */
    protected function formViewData(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'rules' => ReminderRule::orderBy('days_before', 'desc')->get(),
            'modes' => ReminderMode::cases(),
        ];
    }
}
