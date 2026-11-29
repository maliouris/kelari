# Kelari: CLAUDE.md

## Project Overview

Kelari is a Laravel + NativePHP Mobile app that tracks the products stored in a household (name, expiry date, optional category and storage location) and sends **on-device local notifications** before they expire. Modeled on the sibling `vrefos` app (`~/projects/vrefos`): same stack and conventions, simpler UI.

It is a **single-user, on-device app**: no authentication, no `User` model, no remote server. All data lives in on-device SQLite.

## Tech Stack

- PHP 8.5 + Node 24 (mise, see `mise.toml`), Laravel 13, NativePHP Mobile v4 (`nativephp/mobile`, which already ships the `System` facade, so no `mobile-system` package)
- Livewire v4, Tailwind v4, daisyUI v5, MaryUI v2 (`x-mary-` prefix), Schedule-X v4 + `temporal-polyfill` (pinned to 0.3.2, a Schedule-X peer requirement) for `/calendar`
- Local notifications: `ikromjon/nativephp-mobile-local-notifications` via a composer **path repository** (`/home/imaliouris/projects/nativephp-mobile-local-notifications`, symlinked)
- SQLite everywhere (device, local, tests). Sessions use the `file` driver (there is no `sessions` table).

## Running

```bash
php artisan migrate            # includes the default reminder rules/message
php artisan db:seed            # optional demo products
npm run dev                    # Vite
php artisan serve              # browser preview
php artisan test --compact
./vendor/bin/pint
```

Native builds (`npm run build -- --mode=android`, `php artisan native:install`, `php artisan native:run android`) are run by the user, not by Claude. `native:install` has not been run yet.

If `mise` reports an untrusted `mise.toml`, run `mise trust` yourself or call the binaries from `mise where php`.

## Data model

```
Category (name NOCASE-unique)      Location (name NOCASE-unique; will grow parent_id/map fields)
Product: name, expires_on, category_id?, location_id?, quantity, notes?, consumed_at?,
         reminder_mode (default|custom|off), scheduled_notification_keys, notification_scheduled_at
ReminderRule: name, days_before, time "HH:MM", is_default, enabled
Notification (reusable message): title, description?   placeholders: #{product} #{location} #{days} #{when}
pivots: notification_reminder_rule, product_reminder_rule
Setting: key/value (device_timezone)
```

- `reminder_mode = default` → every enabled rule with `is_default`; `custom` → the product's own rules; `off` → nothing.
- The two default rules ("1 week before", "1 day before" at 09:00) and one message are created by a **migration** (`..._seed_default_reminders`), because no seeder runs on the device. Tests therefore start with them.
- `Product` sets in-memory `$attributes` defaults (`reminder_mode`, `quantity`): observers run before a refresh, so the model must be usable right after `create()`.
- Category/location FKs are `nullOnDelete`: deleting one keeps the products.
- `consumed_at` = used up/thrown away: hides the product from Home and cancels its reminders.

## Notification engine

`app/Services/ExpiryScheduler.php` is the single chokepoint. Every alarm is one-shot at `expires_on − days_before` at the rule's time, in the device timezone (`Setting device_timezone`, default UTC), converted to a UTC timestamp; past times are skipped. Keys: `product-{id}-rule-{id}-notif-{id}`, stored on `Product::scheduled_notification_keys`.

- Plugin calls go only through `dispatchSchedule()` / `dispatchCancel()` (guarded by `function_exists('nativephp_call')`); tests swap in `Tests\Support\FakeExpiryScheduler` (bound in `tests/TestCase.php`).
- `ProductObserver` reschedules on create/update (name, expiry, location, mode, consumed_at) and cancels on delete. Rule-pivot changes don't trigger it, so `ManagesProductForm::syncRulesAndReschedule()` reschedules explicitly.
- Editing/deleting rules, messages and locations reschedules the affected products (collect them *before* deleting).
- `cancelFor()` only saves bookkeeping while the model `exists` (otherwise deleting would re-insert the row).
- `NativeServiceProvider::boot()` resyncs everything once per session (5-minute cache) to recover alarms cleared by a reboot; it swallows `QueryException` so migrating a fresh DB doesn't crash.
- Permission flow is copied from vrefos: `NotificationPermission`, `HandlesNotificationPermission`, the banner component and `autoRequestNotificationPermission` in `resources/js/app.js` (client-side prompt, never at provider boot). Livewire and `_native/*` are CSRF-exempt in `bootstrap/app.php` (stale DOM restored by the webview).

## Pages (Livewire full-page, `layouts::app`)

| URI | Route | Component |
|---|---|---|
| `/` | `home` | `Pages\Home\Index`: Expired / Expiring this week / Later |
| `/products`, `/products/add`, `/products/{product}/edit` | `products.*` | `Pages\Product\{Index,Create,Edit}`, shared `ManagesProductForm` + `product/form` partial |
| `/calendar` | `calendar` | `Pages\Calendar\Index` (Schedule-X month + list, events via `fetchEvents` → `getEvents()`) |
| `/reminders` | `reminders` | `Pages\Reminder\Index`: rules and message library |
| `/storage` | `storage` | `Pages\Storage\Index`: categories and locations |

Conventions kept from vrefos: bottom tab bar, Mary toasts (`Mary\Traits\Toast`), `<x-confirm-delete>` for destructive actions, Cancel/Save buttons, `j M Y` dates, tappable cards with `role`/`tabindex`/Enter, `aria-pressed` on toggle chips, icon-only buttons with `aria-label`. Blade gotcha: `@js()` is not compiled inside `<x-...>` attributes; use `{{ }}`.

## Testing

PHPUnit, in-memory SQLite, `RefreshDatabase`, Livewire component tests. `php artisan test --compact`.

## Future work

See `docs/ideas.md`, mainly the visual storage map.

## Documentation Lookup

Use **Context7 MCP** first (`resolve-library-id` → `query-docs`) for library docs.
