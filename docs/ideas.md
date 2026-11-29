# Kelari: deferred ideas

## Visual storage map (planned)

Let the user draw their storage (rooms, fridge, pantry shelves) and tap a spot to see what is stored there.

- `locations` is a plain name table today. Extend it with a new migration: `parent_id` (self-reference, so Kitchen → Fridge → Top shelf), plus layout fields `map_x`, `map_y`, `width`, `height` (and optionally `shape`/`colour`, and a floor-plan image on the root location).
- Products keep pointing at `location_id`; no product data changes.
- New `/map` page: drag and resize rooms/shelves, tap one to open the product list filtered by that location (reuse `Product\Index` with `locationId`, including child locations).
- Reach it from the Storage page or add a tab.

## Other ideas

- Barcode scan (NativePHP camera) to prefill the product name.
- "Use first" hint on Home for products in the same category with an earlier expiry.
- Shopping list built from used-up products.
- Export/import backup (JSON), since all data is on-device.
- Per-product notification time override.
