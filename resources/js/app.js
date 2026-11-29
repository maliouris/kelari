import './planning-calendar.js';

/**
 * Auto-open the OS notification permission dialog, called via x-init on the
 * permission banner (which only renders when permission isn't granted).
 *
 * Deliberately NOT a Livewire request: a failed HTTP call at app cold start
 * would pop Livewire's error modal. This posts straight to NativePHP's bridge
 * endpoint, swallows all failures, and only marks the sessionStorage guard on
 * success so a cold-start hiccup retries on the next page visit. The dialog's
 * outcome flows back through the plugin's native events into the Livewire banner.
 */
window.autoRequestNotificationPermission = () => {
    const guard = 'notification-permission-prompted';
    if (sessionStorage.getItem(guard)) {
        return;
    }
    // Give the native runtime a moment to settle after a cold start.
    setTimeout(() => {
        fetch('/_native/api/call', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({ method: 'LocalNotifications.RequestPermission', params: {} }),
        })
            .then((response) => {
                if (response.ok) {
                    sessionStorage.setItem(guard, '1');
                }
            })
            .catch(() => {});
    }, 800);
};
