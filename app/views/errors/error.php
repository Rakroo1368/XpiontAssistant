<?php
/**
 * قالب صفحه‌ی خطا؛ مستقل از هدر/منو و بدون نیاز به دیتابیس، تا حتی هنگام خطای سیستم هم نمایش داده شود.
 * متغیرها: $errorCode $errorTitle $errorMessage $errorTone $errorIcon $baseUrl $isLoggedIn $incident $debug
 */
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$icons = [
    'search' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.6-4.6"/><path d="M8.6 9.2a2.6 2.6 0 0 1 4.8 1.2c0 1.6-2.4 1.8-2.4 3.2" stroke-width="1.6"/><path d="M11 16.6h.01" stroke-width="2.4"/>',
    'lock' => '<rect x="5" y="11" width="14" height="10" rx="2.4"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/><path d="M12 15.2v2.4"/>',
    'key' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9"/><path d="M16 7l3 3"/><path d="M14 9l2 2"/>',
    'alert' => '<path d="M12 3.2l10 17.6H2z"/><path d="M12 10v4.6"/><path d="M12 17.8h.01" stroke-width="2.4"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/>',
    'tool' => '<path d="M14.7 6.3a4 4 0 0 0-5 5L3 18l3 3 6.7-6.7a4 4 0 0 0 5-5l-2.4 2.4-2.6-.6-.6-2.6z"/>',
    'doc' => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/><path d="M9 12h6M9 16h6"/>',
];
$iconPaths = $icons[$errorIcon] ?? $icons['alert'];
$secondaryHome = $isLoggedIn ? $baseUrl . 'dashboard' : $baseUrl . 'login';
$primaryLabel = $isLoggedIn ? 'رفتن به داشبورد' : 'ورود به سیستم';
$primaryHref = $errorCode === 401 ? $baseUrl . 'login' : $secondaryHome;
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $e($errorCode) ?> | <?= $e($errorTitle) ?></title>
    <link rel="icon" type="image/png" href="<?= $e($baseUrl) ?>build/img/favicon.png">
    <script>
        (function () {
            var theme = null;
            try { theme = localStorage.getItem('xpoint-theme'); } catch (error) {}
            if (!theme) theme = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <style>
        @font-face {
            font-family: XPointFa;
            src: url("<?= $e($baseUrl) ?>build/fonts/Vazirmatn-Variable.woff2") format("woff2");
            font-weight: 100 900;
            font-display: swap;
        }

        :root {
            --bg: #f2f3f1; --card: #ffffff; --ink: #22272a; --body: #4e575b; --muted: #626d71; --line: #dfe3df;
            --raised: #f6f6f2; --shadow: 0 18px 50px rgba(37, 55, 42, .10);
            --brand: #f26322; --brand-dark: #d94f0d; --brand-soft: #fff1e6;
            --warn: #b7791f; --warn-soft: #fff6e0; --danger: #b42335; --danger-soft: #fdecee;
            --glow: rgba(242, 99, 34, .16);
        }

        html[data-theme="dark"] {
            --bg: #141a20; --card: #1d242c; --ink: #f1f4f7; --body: #d3dce5; --muted: #aebbc9; --line: #43505d;
            --raised: #252e38; --shadow: 0 22px 60px rgba(0, 0, 0, .40);
            --brand: #e0561a; --brand-dark: #bd4714; --brand-soft: #3b2c23;
            --warn: #ffd18a; --warn-soft: #3a3120; --danger: #ffabb7; --danger-soft: #3d2328;
            --glow: rgba(224, 86, 26, .20);
            color-scheme: dark;
        }

        .tone-brand { --tone: var(--brand); --tone-soft: var(--brand-soft); --tone-btn: var(--brand); --tone-btn-dark: var(--brand-dark); }
        .tone-warn { --tone: var(--warn); --tone-soft: var(--warn-soft); --tone-btn: #c27d12; --tone-btn-dark: #a2680d; }
        .tone-danger { --tone: var(--danger); --tone-soft: var(--danger-soft); --tone-btn: #c02a3d; --tone-btn-dark: #a02133; }
        html[data-theme="dark"] .tone-warn { --tone-btn: #b9770e; --tone-btn-dark: #96600b; }
        html[data-theme="dark"] .tone-danger { --tone-btn: #b02538; --tone-btn-dark: #8f1c2d; }

        * { box-sizing: border-box; }

        html, body { margin: 0; min-height: 100%; }

        body {
            font-family: XPointFa, Vazirmatn, Tahoma, "Segoe UI", sans-serif;
            background:
                radial-gradient(60rem 28rem at 85% -10%, var(--glow), transparent 60%),
                radial-gradient(40rem 22rem at 0% 110%, var(--glow), transparent 60%),
                var(--bg);
            color: var(--body);
            line-height: 1.9;
            -webkit-font-smoothing: antialiased;
        }

        .err-wrap { min-height: 100vh; display: grid; place-items: center; padding: 24px 16px; }

        .err-card {
            width: 100%; max-width: 560px; text-align: center;
            background: var(--card); border: 1px solid var(--line); border-radius: 24px;
            box-shadow: var(--shadow); padding: 36px 28px 28px; position: relative; overflow: hidden;
        }

        .err-card::before {
            content: ""; position: absolute; inset: 0 0 auto 0; height: 5px;
            background: linear-gradient(90deg, var(--tone), transparent);
        }

        .err-logo { height: 34px; width: auto; margin: 0 auto 22px; display: block; }
        .logo-dark { display: none; }
        html[data-theme="dark"] .logo-light { display: none; }
        html[data-theme="dark"] .logo-dark { display: block; }

        .err-art {
            width: 92px; height: 92px; margin: 0 auto 6px; border-radius: 50%;
            background: var(--tone-soft); color: var(--tone); display: grid; place-items: center;
        }

        .err-art svg { width: 46px; height: 46px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }

        .err-code {
            direction: ltr; margin: 4px 0 0; font-size: clamp(64px, 20vw, 108px); line-height: 1.1; font-weight: 800; letter-spacing: 4px;
            background: linear-gradient(180deg, var(--tone), color-mix(in srgb, var(--tone) 40%, transparent));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }

        .err-title { margin: 6px 0 8px; color: var(--ink); font-size: 22px; font-weight: 800; }
        .err-message { margin: 0 auto; max-width: 440px; color: var(--muted); font-size: 14.5px; }

        .err-actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 26px; }

        .err-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 0 22px;
            border-radius: 12px; font: inherit; font-size: 14px; font-weight: 700; text-decoration: none; cursor: pointer;
            border: 1px solid transparent; transition: background-color .15s ease, border-color .15s ease, transform .1s ease;
        }

        .err-btn:active { transform: translateY(1px); }
        .err-btn-primary { background: var(--tone-btn); color: #fff; }
        .err-btn-primary:hover { background: var(--tone-btn-dark); color: #fff; }
        .err-btn-ghost { background: var(--raised); color: var(--ink); border-color: var(--line); }
        .err-btn-ghost:hover { border-color: var(--tone); color: var(--ink); }
        .err-btn:focus-visible { outline: 3px solid color-mix(in srgb, var(--tone) 45%, transparent); outline-offset: 2px; }

        .err-meta { margin-top: 22px; padding-top: 14px; border-top: 1px dashed var(--line); font-size: 12px; color: var(--muted); }
        .err-meta code { direction: ltr; unicode-bidi: embed; background: var(--raised); border: 1px solid var(--line); border-radius: 6px; padding: 1px 8px; color: var(--ink); font-weight: 700; letter-spacing: 1px; }

        .err-debug { margin-top: 16px; text-align: left; direction: ltr; }
        .err-debug summary { cursor: pointer; font-size: 12px; color: var(--muted); }
        .err-debug pre { margin: 8px 0 0; padding: 12px; border-radius: 10px; background: var(--raised); border: 1px solid var(--line); color: var(--ink); font-size: 12px; line-height: 1.6; white-space: pre-wrap; word-break: break-word; }

        @media (max-width: 480px) {
            .err-card { padding: 28px 18px 22px; border-radius: 20px; }
            .err-actions .err-btn { width: 100%; }
            .err-title { font-size: 19px; }
        }

        @media (prefers-reduced-motion: reduce) { .err-btn { transition: none; } }
    </style>
</head>

<body>
    <main class="err-wrap">
        <section class="err-card tone-<?= $e($errorTone) ?>" role="alert" aria-labelledby="errTitle">
            <img class="err-logo logo-light" src="<?= $e($baseUrl) ?>build/img/xpoint-logo-light.png" alt="مادیران">
            <img class="err-logo logo-dark" src="<?= $e($baseUrl) ?>build/img/xpoint-logo-dark.png" alt="مادیران">

            <div class="err-art" aria-hidden="true"><svg viewBox="0 0 24 24"><?= $iconPaths ?></svg></div>
            <div class="err-code" aria-label="کد خطا <?= $e($errorCode) ?>"><?= $e($errorCode) ?></div>
            <h1 class="err-title" id="errTitle"><?= $e($errorTitle) ?></h1>
            <p class="err-message"><?= $e($errorMessage) ?></p>

            <div class="err-actions">
                <a class="err-btn err-btn-primary" href="<?= $e($primaryHref) ?>"><?= $errorCode === 401 ? 'ورود به سیستم' : $e($primaryLabel) ?></a>
                <?php if ($errorCode >= 500 || $errorCode === 419): ?>
                    <button type="button" class="err-btn err-btn-ghost" onclick="location.reload()">تلاش دوباره</button>
                <?php else: ?>
                    <button type="button" class="err-btn err-btn-ghost" onclick="history.length > 1 ? history.back() : location.assign('<?= $e($secondaryHome) ?>')">بازگشت به صفحه‌ی قبل</button>
                <?php endif; ?>
            </div>

            <?php if ($incident): ?>
                <div class="err-meta">کد پیگیری خطا: <code><?= $e($incident) ?></code> — هنگام تماس با پشتیبانی این کد را اعلام کنید.</div>
            <?php endif; ?>

            <?php if ($debug): ?>
                <details class="err-debug">
                    <summary>جزئیات فنی (فقط در محیط توسعه)</summary>
                    <pre><?= $e($debug) ?></pre>
                </details>
            <?php endif; ?>
        </section>
    </main>
</body>

</html>
