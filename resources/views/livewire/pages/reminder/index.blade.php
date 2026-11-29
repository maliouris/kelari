<div class="space-y-6">
    <x-notification-permission-banner :status="$permissionStatus" />

    <section class="space-y-3" aria-label="Reminders">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-extrabold">Reminders</h1>
            <button type="button" class="btn btn-primary btn-sm" wire:click="openRule()"><x-mary-icon name="o-plus" class="w-5 h-5" /> Add</button>
        </div>
        <p class="text-base-content/70">Rules marked <span class="font-semibold">default</span> apply to every product that uses default reminders.</p>

        @foreach ($rules as $rule)
            <div wire:key="rule-{{ $rule->id }}" role="button" tabindex="0" wire:click="openRule({{ $rule->id }})" @keydown.enter.self="$wire.openRule({{ $rule->id }})"
                class="card bg-base-100 shadow-sm cursor-pointer active:bg-base-200 transition-colors {{ $rule->enabled ? '' : 'opacity-60' }}">
                <div class="card-body p-4 gap-1">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-bold">{{ $rule->name }}</h3>
                        <div @click.stop class="shrink-0">
                            <input type="checkbox" class="toggle toggle-primary" wire:click="toggleEnabled({{ $rule->id }})" @checked($rule->enabled) aria-label="Enable {{ $rule->name }}" />
                        </div>
                    </div>
                    <p class="text-sm text-base-content/70">{{ $rule->whenLabel() }} at {{ $rule->time }}</p>
                    <div class="flex flex-wrap gap-1">
                        @if ($rule->is_default)<span class="badge badge-primary badge-soft badge-sm">Default</span>@endif
                        @if ($rule->notifications_count === 0)<span class="badge badge-warning badge-sm">No message</span>@endif
                    </div>
                </div>
            </div>
        @endforeach
    </section>

    <section class="space-y-3" aria-label="Messages">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-extrabold">Messages</h2>
            <button type="button" class="btn btn-outline btn-sm" wire:click="openMessage()"><x-mary-icon name="o-plus" class="w-5 h-5" /> Add</button>
        </div>
        <p class="text-base-content/70 text-sm">Placeholders: <code>#{product}</code> <code>#{location}</code> <code>#{days}</code> <code>#{when}</code></p>
        @foreach ($messages as $message)
            <div wire:key="message-{{ $message->id }}" role="button" tabindex="0" wire:click="openMessage({{ $message->id }})" @keydown.enter.self="$wire.openMessage({{ $message->id }})"
                class="card bg-base-100 shadow-sm cursor-pointer active:bg-base-200">
                <div class="card-body p-4 gap-0">
                    <h3 class="font-semibold">{{ $message->title }}</h3>
                    @if ($message->description)<p class="text-sm text-base-content/70">{{ $message->description }}</p>@endif
                </div>
            </div>
        @endforeach
    </section>

    {{-- Rule editor (persistent: only Cancel/Save close it). --}}
    <x-mary-modal wire:model="showRuleModal" title="{{ $ruleId ? 'Edit reminder' : 'New reminder' }}" persistent class="modal-bottom sm:modal-middle">
        <form wire:submit="saveRule" class="space-y-4">
            <x-mary-input label="Name" wire:model="ruleName" placeholder="e.g. 3 days before" />
            <div class="grid grid-cols-2 gap-3">
                <x-mary-input label="Days before" type="number" min="0" wire:model="daysBefore" hint="0 = on the day" />
                <x-mary-input label="At" type="time" wire:model="time" />
            </div>
            <div class="space-y-1">
                <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" class="toggle toggle-primary" wire:model="isDefault" /> <span>Use by default</span></label>
                <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" class="toggle toggle-primary" wire:model="enabled" /> <span>Enabled</span></label>
            </div>
            <fieldset class="space-y-2">
                <legend class="label font-semibold">Messages</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($messages as $message)
                        <button type="button" wire:click="toggleMessage({{ $message->id }})" aria-pressed="{{ in_array($message->id, $messageIds, true) ? 'true' : 'false' }}"
                            class="btn btn-sm {{ in_array($message->id, $messageIds, true) ? 'btn-accent' : 'btn-outline' }}">{{ $message->title }}</button>
                    @endforeach
                </div>
                <x-mary-input wire:model="newMessageTitle" placeholder="Or write a new message" aria-label="New message" />
                @if (empty($messageIds) && trim($newMessageTitle) === '')<p class="text-sm text-warning">No message: this reminder won't notify you.</p>@endif
            </fieldset>
            <div class="flex gap-2">
                @if ($ruleId)<button type="button" class="btn btn-error btn-outline" wire:click="promptDeleteRule" aria-label="Delete reminder"><x-mary-icon name="o-trash" class="w-5 h-5" /></button>@endif
                <button type="button" class="btn btn-ghost flex-1" wire:click="$set('showRuleModal', false)">Cancel</button>
                <button type="submit" class="btn btn-primary flex-1" wire:loading.attr="disabled" wire:target="saveRule">Save</button>
            </div>
        </form>
    </x-mary-modal>

    <x-mary-modal wire:model="showMessageModal" title="{{ $messageId ? 'Edit message' : 'New message' }}" persistent class="modal-bottom sm:modal-middle">
        <form wire:submit="saveMessage" class="space-y-4">
            <x-mary-input label="Title" wire:model="messageTitle" placeholder="#{product} expires #{when}" />
            <x-mary-input label="Text (optional)" wire:model="messageDescription" />
            <div class="flex gap-2">
                @if ($messageId)<button type="button" class="btn btn-error btn-outline" wire:click="promptDeleteMessage" aria-label="Delete message"><x-mary-icon name="o-trash" class="w-5 h-5" /></button>@endif
                <button type="button" class="btn btn-ghost flex-1" wire:click="$set('showMessageModal', false)">Cancel</button>
                <button type="submit" class="btn btn-primary flex-1" wire:loading.attr="disabled" wire:target="saveMessage">Save</button>
            </div>
        </form>
    </x-mary-modal>

    <x-confirm-delete :show="$showDeleteRuleModal" title="Delete reminder?" message="Products using it will no longer be notified by it." confirm="confirmDeleteRule" cancel="$set('showDeleteRuleModal', false)" />
    <x-confirm-delete :show="$showDeleteMessageModal" title="Delete message?" message="Reminders using it will stop sending it." confirm="confirmDeleteMessage" cancel="$set('showDeleteMessageModal', false)" />
</div>
