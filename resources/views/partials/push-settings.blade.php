{{-- Phone (Web Push) notification setup. Shown inside the Profile page's
     Selling panel, because push alerts are only sent for new emergency
     requests that match a seller's available listings. --}}
<section class="push-settings" aria-labelledby="push-heading" data-push-settings
         data-public-key="{{ config('webpush.vapid.publicKey') }}"
         data-subscribe-url="{{ route('push.subscribe', [], false) }}"
         data-status-url="{{ route('push.status', [], false) }}"
         data-unsubscribe-url="{{ route('push.unsubscribe', [], false) }}">
    <h3 class="subheading" id="push-heading">Phone notifications</h3>
    <p class="field-hint">Receive phone alerts for new emergency requests that match your available listings. Delivery depends on your connection and phone settings.</p>
    <p class="field-hint">Signing out disables this browser's subscription. Other subscribed devices stay registered.</p>
    <input type="hidden" data-push-csrf value="{{ csrf_token() }}">
    <p data-push-status role="status" aria-live="polite">Checking this browser...</p>
    <div class="push-actions">
        <button type="button" class="btn btn-primary" data-push-enable disabled>Enable phone notifications</button>
        <button type="button" class="btn btn-secondary" data-push-test disabled>Show a test notification</button>
        <button type="button" class="btn btn-secondary" data-push-disable disabled>Disable on this device</button>
    </div>
    <p class="push-note">The test checks notification display on this phone; it is not a server-delivery test.</p>
    <noscript>Enable JavaScript to set up phone notifications.</noscript>
</section>
