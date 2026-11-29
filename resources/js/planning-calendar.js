import 'temporal-polyfill/global';
import { createCalendar, createViewMonthAgenda, createViewList } from '@schedule-x/calendar';
import { createEventsServicePlugin } from '@schedule-x/events-service';
import '@schedule-x/theme-default/dist/index.css';
import '../css/calendar.css';

/**
 * Initializes the Schedule-X calendar on the `/calendar` page. The element carries
 * `wire:ignore` (Livewire never touches its DOM), so this runs once per page visit
 * via Alpine's `x-init`.
 *
 * Events come from `$wire.getEvents(from, to, timeZone)` through the `fetchEvents`
 * callback (not `onRangeUpdate`, which Schedule-X skips for the first range).
 * Schedule-X v4 only accepts Temporal objects, so ISO strings are converted here.
 */
window.initKelariCalendar = ($wire, el) => {
    if (el._scheduleXCalendar) {
        return;
    }

    const eventsService = createEventsServicePlugin();
    const timeZone = Temporal.Now.timeZoneId();
    let lastRange = null;

    const loadEvents = async (range) => {
        // Month agenda ranges are PlainDates, list ranges ZonedDateTimes: only the
        // calendar date matters server-side, so normalize to the first 10 chars.
        lastRange = {
            from: range.start.toString().slice(0, 10),
            to: range.end.toString().slice(0, 10),
        };

        const events = await $wire.getEvents(lastRange.from, lastRange.to, timeZone);

        return events.map((event) => ({
            ...event,
            start: Temporal.PlainDate.from(event.start),
            end: Temporal.PlainDate.from(event.end),
        }));
    };

    const reloadEvents = async () => {
        if (!lastRange) {
            return;
        }

        try {
            eventsService.set(await loadEvents({
                start: Temporal.PlainDate.from(lastRange.from),
                end: Temporal.PlainDate.from(lastRange.to),
            }));
        } catch (error) {
            console.error('Failed to reload calendar events', error);
        }
    };

    const calendar = createCalendar(
        {
            views: [createViewMonthAgenda(), createViewList()],
            defaultView: createViewMonthAgenda().name,
            events: [],
            timezone: timeZone,
            locale: 'en-GB',
            calendars: JSON.parse(el.dataset.calendars || '{}'),
            callbacks: {
                fetchEvents: loadEvents,
                onEventClick(calendarEvent) {
                    $wire.showEvent(calendarEvent.id.toString());
                },
            },
        },
        [eventsService],
    );

    calendar.render(el);
    el._scheduleXCalendar = calendar;

    // Product/rule edits happen in Livewire, outside this wire:ignore'd element,
    // so the server tells us when to re-query. Livewire.on returns its own cleanup.
    const offChanged = Livewire.on('calendar-events-changed', reloadEvents);

    document.addEventListener('livewire:navigating', function cleanup() {
        if (typeof offChanged === 'function') {
            offChanged();
        }

        el._scheduleXCalendar = null;
        document.removeEventListener('livewire:navigating', cleanup);
    }, { once: true });
};
