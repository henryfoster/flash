self.addEventListener('push', event => {
    try {
        const Notification = event.data.json();
        event.waitUntil(
            self.registration.showNotification(Notification.title || '', Notification.options || {})
        );
    } catch (e) {
        try {
            const Notification = event.data.text();
            event.waitUntil(
                self.registration.showNotification('Notification', {body: Notification})
            );
        } catch (e) {
            event.waitUntil(
                self.registration.showNotification('')
            );
        }
    }
});

self.addEventListener('notificationclick', function(event) {
    event.notification.close();

    // Get the URL from the notification data
    const urlToOpen = event.notification.data?.url;
    console.log(urlToOpen)
    if (urlToOpen) {
        // Open the URL when the notification is clicked
        event.waitUntil(
            clients.openWindow(urlToOpen)
        );
    }
});
