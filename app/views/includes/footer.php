</section>
<!-- Main Footer -->
<footer class="main-footer">
    <!-- To the right -->
    <div class="pull-right hidden-xs">

    </div>
    <!-- Default to the left -->
    کپی‌رایت © مادیران 2025
</footer>

<!-- Add the sidebar's background. This div must be placed
         immediately after the control sidebar -->
<div class="control-sidebar-bg"></div>


</div>

<script type='text/javascript'>
    /* <![CDATA[ */
    var app_vars = {
        "base_url": "https:\/\/rizy.ir\/",
        "language": "fa_IR",
        "copy": "کپی",
        "copied": "کپی شده!",
        "user_id": 25582,
        "home_shortening_register": "yes",
        "enable_captcha": "yes",
        "captcha_type": "invisible-recaptcha",
        "reCAPTCHA_site_key": "6LeB23IUAAAAANqUeHAWxNKnLJMKcmzhlcJC0DSo",
        "invisible_reCAPTCHA_site_key": "6LeS2JQUAAAAANEw7L9o37-lDrG_iQRQsdotbtaS",
        "solvemedia_challenge_key": "JfkCu.0Yufl1tGVq-3d0-9lyTrSwAz7t",
        "coinhive_site_key": "",
        "coinhive_hashes": "1024",
        "captcha_short_anonymous": "0",
        "captcha_shortlink": "no",
        "captcha_signin": "yes",
        "captcha_signup": "yes",
        "captcha_forgot_password": "yes",
        "captcha_contact": "yes"
    };
</script>
<script src="<?= BASE_URL ?>build/js/sweetalert2.all.min.js"></script>
<script src="<?= BASE_URL ?>build/js/additional.js"></script>
<script>window.CSRF_TOKEN = <?= json_encode($_SESSION['_csrf_token'] ?? '') ?>;</script>
<script src="<?= BASE_URL ?>build/js/ajax.js?ver=2"></script>
<script src="<?= BASE_URL ?>build/js/jalali-dates.js?ver=1" defer></script>
<?php if (can('handle_scenario_calls')): ?>
<script>
    // اعلان تماس‌های در صف، هر دقیقه به‌روز می‌شود.
    setInterval(async () => {
        try {
            const response = await fetch('<?= BASE_URL ?>scenario-tasks-count', { credentials: 'same-origin' });
            const result = await response.json();
            document.querySelectorAll('.scenario-task-badge').forEach(badge => {
                badge.textContent = result.count;
                badge.hidden = !result.count;
            });
        } catch (error) {}
    }, 60000);
</script>
<?php endif ?>
<script src="<?= BASE_URL ?>build/js/ads.js"></script>
<script src="<?= BASE_URL ?>build/js/dashboard.min.js?ver=5.3.0"></script>
<script src="<?= BASE_URL ?>build/bootstrap/assets/dist/js/bootstrap.bundle.min.js"></script>
<!-- <script src="<?= BASE_URL ?>build/js/chart.js "></script> -->



<!-- <link rel="stylesheet" href="<?= BASE_URL ?>cloud_theme/css/morris.css" />
<script src="<?= BASE_URL ?>cloud_theme/css/raphael-min.js"></script>
<script src="https://rizy.ir/cloud_theme/css/morris.min.js"></script> -->


<script>
    // Initialize the Jalali date/time picker after page controls have been rendered.
    if (window.jalaliDatepicker && typeof window.jalaliDatepicker.startWatch === 'function') {
        window.jalaliDatepicker.startWatch({ time: true, persianDigits: false, targetValueInput: 'attr', targetValueType: 'attr' });
    }
</script>

<script>
    (function() {
        // گرفتن URL جاری
        var url = window.location.href;

        // بررسی آخر URL، اگر "#" بود حذفش کن
        if (url.endsWith('#')) {
            history.replaceState(null, document.title, url.slice(0, -1));
        }
    })();
</script>





</body>

</html>