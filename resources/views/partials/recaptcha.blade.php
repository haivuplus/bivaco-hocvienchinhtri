@if (get_setting('recaptcha_enable'))
    <div class="{{ $class ?? 'form-recaptcha' }}">
        <div class="g-recaptcha" data-sitekey="{{ get_setting('recaptcha_site_key') }}"></div>
    </div>

    @pushOnce('scripts')
        <script>
            (function() {
                var loaded = false;
                var loadRecaptcha = function() {
                    if (loaded) return;
                    loaded = true;
                    var script = document.createElement('script');
                    script.src = "https://www.google.com/recaptcha/api.js";
                    script.async = true;
                    script.defer = true;
                    document.body.appendChild(script);
                };
                ['mousemove', 'touchstart', 'scroll', 'keydown'].forEach(function(evt) {
                    window.addEventListener(evt, loadRecaptcha, { once: true, passive: true });
                });
            })();
        </script>
    @endPushOnce
@endif
