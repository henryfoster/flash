import { Controller } from "@hotwired/stimulus";
import Webpush from 'webpush-client';
export default class extends Controller {
    static targets = ["subscribeButton", "unsubscribeButton"];
    static values = { webPushPublic: String }
    async connect() {
        console.log('notification controller connected!')
        try {
            // Initialize WebPush client
            this.webPushClient = await Webpush.create({
                serviceWorkerPath: '/webpush-sw.js',
                serverKey: this.webPushPublicValue,
                subscribeUrl: '/webpush/'
            });

            await this.updateButtonVisibility();
        } catch (error) {
            console.error('Webpush init failed: ', error)
        }

    }

    async updateButtonVisibility() {
        const currentSubscription = await this.webPushClient.getSubscription(); // what if my app has multiple different?

        if (currentSubscription) {
            this.subscribeButtonTarget.style.display = 'none';
            this.unsubscribeButtonTarget.style.display = 'inline-block';
        } else {
            this.subscribeButtonTarget.style.display = 'inline-block';
            this.unsubscribeButtonTarget.style.display = 'none';
        }
    }

    async subscribe() {
        try {
            await this.webPushClient.subscribe();
            await this.updateButtonVisibility();
        } catch (error) {
            console.error('Subscription failed:', error);
        }
    }

    async unsubscribe() {
        try {
            await this.webPushClient.unsubscribe();
            await this.updateButtonVisibility();
        } catch (error) {
            console.error('Subscription failed:', error);
        }
    }
}
