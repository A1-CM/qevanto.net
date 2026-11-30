<div>
    <!-- We must ship. - Taylor Otwell -->
</div>
<div class="consent-overlay" id="consent-banner" hidden>
    <section class="consent-dialog" role="dialog" aria-modal="true" aria-labelledby="consent-title" aria-describedby="consent-description">
        <img class="consent-image" src="{{ asset('images/qevanto-site-image.webp') }}" alt="">
        <div class="consent-content">
            <span class="eyebrow">Your privacy choices</span>
            <h2 id="consent-title">Choose what this browser may store.</h2>
            <p id="consent-description">Essential storage keeps sign-in, security, and your saved preference working. Optional analytics are not installed, and no analytics service will load if you allow that category today.</p>
            <div class="consent-options">
                <label class="consent-option"><input type="checkbox" checked disabled><span><strong>Essential</strong><small>Always active for account sessions and security.</small></span></label>
                <label class="consent-option"><input type="checkbox" id="optional-analytics"><span><strong>Optional analytics</strong><small>Currently inactive; your choice is saved for future preference handling.</small></span></label>
            </div>
            <div class="consent-actions">
                <button class="button button-light" type="button" data-consent="essential">Essential only</button>
                <button class="button button-light" type="button" data-consent="save">Save my choices</button>
                <button class="button button-dark" type="button" data-consent="all">Allow optional</button>
            </div>
            <a class="consent-details" href="{{ route('cookie-preferences') }}">Read the cookie preferences page</a>
        </div>
    </section>
</div>
