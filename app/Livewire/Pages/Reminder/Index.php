<?php

namespace App\Livewire\Pages\Reminder;

use App\Livewire\Concerns\HandlesNotificationPermission;
use App\Models\Notification;
use App\Models\ReminderRule;
use App\Services\ExpiryScheduler;
use Livewire\Component;
use Mary\Traits\Toast;

/**
 * Reminder rules ("N days before at HH:MM") and the reusable message library.
 * Saving or deleting either reschedules every product it affects.
 */
class Index extends Component
{
    use HandlesNotificationPermission;
    use Toast;

    // ---- Rule editor
    public bool $showRuleModal = false;

    public ?int $ruleId = null;

    public string $ruleName = '';

    public int $daysBefore = 1;

    public string $time = '09:00';

    public bool $isDefault = true;

    public bool $enabled = true;

    /** @var array<int, int> */
    public array $messageIds = [];

    public string $newMessageTitle = '';

    public bool $showDeleteRuleModal = false;

    // ---- Message editor
    public bool $showMessageModal = false;

    public ?int $messageId = null;

    public string $messageTitle = '';

    public string $messageDescription = '';

    public bool $showDeleteMessageModal = false;

    public function openRule(?int $id = null): void
    {
        $this->resetValidation();
        $this->ruleId = $id;

        if ($id) {
            $rule = ReminderRule::with('notifications')->findOrFail($id);
            $this->ruleName = $rule->name;
            $this->daysBefore = $rule->days_before;
            $this->time = $rule->time;
            $this->isDefault = $rule->is_default;
            $this->enabled = $rule->enabled;
            $this->messageIds = $rule->notifications->pluck('id')->all();
        } else {
            $this->reset(['ruleName', 'messageIds']);
            $this->daysBefore = 1;
            $this->time = '09:00';
            $this->isDefault = true;
            $this->enabled = true;
            $this->messageIds = Notification::orderBy('id')->limit(1)->pluck('id')->all();
        }

        $this->newMessageTitle = '';
        $this->showRuleModal = true;
    }

    public function toggleMessage(int $id): void
    {
        $this->messageIds = in_array($id, $this->messageIds, true)
            ? array_values(array_diff($this->messageIds, [$id]))
            : [...$this->messageIds, $id];
    }

    public function saveRule(): void
    {
        $this->validate([
            'ruleName' => ['required', 'string', 'max:60'],
            'daysBefore' => ['required', 'integer', 'min:0', 'max:3650'],
            'time' => ['required', 'date_format:H:i'],
            'newMessageTitle' => ['nullable', 'string', 'max:120'],
        ]);

        if (trim($this->newMessageTitle) !== '') {
            $this->messageIds[] = Notification::create(['title' => trim($this->newMessageTitle)])->id;
        }

        $rule = ReminderRule::findOrNew($this->ruleId);
        $before = $rule->exists ? $rule->affectedProducts() : collect();

        $rule->fill([
            'name' => trim($this->ruleName),
            'days_before' => $this->daysBefore,
            'time' => $this->time,
            'is_default' => $this->isDefault,
            'enabled' => $this->enabled,
        ])->save();
        $rule->notifications()->sync(Notification::whereIn('id', $this->messageIds)->pluck('id')->all());

        // Products affected before (e.g. it just stopped being a default) and after.
        app(ExpiryScheduler::class)->rescheduleProducts($before->merge($rule->affectedProducts())->unique('id'));

        $this->showRuleModal = false;
        $this->success('Reminder saved');
    }

    public function toggleEnabled(int $id): void
    {
        $rule = ReminderRule::findOrFail($id);
        $rule->update(['enabled' => ! $rule->enabled]);
        app(ExpiryScheduler::class)->rescheduleProducts($rule->affectedProducts());
    }

    public function promptDeleteRule(): void
    {
        $this->showRuleModal = false;
        $this->showDeleteRuleModal = true;
    }

    public function confirmDeleteRule(): void
    {
        $rule = ReminderRule::findOrFail($this->ruleId);
        $affected = $rule->affectedProducts();
        $rule->delete();

        app(ExpiryScheduler::class)->rescheduleProducts($affected->map->fresh());

        $this->showDeleteRuleModal = false;
        $this->success('Reminder deleted');
    }

    public function openMessage(?int $id = null): void
    {
        $this->resetValidation();
        $this->messageId = $id;
        $message = $id ? Notification::findOrFail($id) : null;
        $this->messageTitle = $message?->title ?? '';
        $this->messageDescription = (string) $message?->description;
        $this->showMessageModal = true;
    }

    public function saveMessage(): void
    {
        $this->validate([
            'messageTitle' => ['required', 'string', 'max:120'],
            'messageDescription' => ['nullable', 'string', 'max:255'],
        ]);

        $message = Notification::findOrNew($this->messageId);
        $message->fill([
            'title' => trim($this->messageTitle),
            'description' => blank($this->messageDescription) ? null : trim($this->messageDescription),
        ])->save();

        $this->rescheduleForMessage($message);

        $this->showMessageModal = false;
        $this->success('Message saved');
    }

    public function promptDeleteMessage(): void
    {
        $this->showMessageModal = false;
        $this->showDeleteMessageModal = true;
    }

    public function confirmDeleteMessage(): void
    {
        $message = Notification::findOrFail($this->messageId);
        $affected = $message->reminderRules->flatMap->affectedProducts()->unique('id');
        $message->delete();

        app(ExpiryScheduler::class)->rescheduleProducts($affected->map->fresh());

        $this->showDeleteMessageModal = false;
        $this->success('Message deleted');
    }

    private function rescheduleForMessage(Notification $message): void
    {
        app(ExpiryScheduler::class)->rescheduleProducts(
            $message->reminderRules->flatMap->affectedProducts()->unique('id')
        );
    }

    public function render()
    {
        return view('livewire.pages.reminder.index', [
            'rules' => ReminderRule::withCount('notifications')->orderByDesc('days_before')->get(),
            'messages' => Notification::orderBy('title')->get(),
        ])->layout('layouts::app');
    }
}
