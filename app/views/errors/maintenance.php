<?php
/** صفحه «در حال به‌روزرسانی»؛ مستقل از هدر و منو. متغیر: $baseUrl */
$base = htmlspecialchars((string) $baseUrl, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>در حال به‌روزرسانی</title>
    <link rel="icon" type="image/png" href="<?= $base ?>build/img/favicon.png">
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
            src: url("<?= $base ?>build/fonts/Vazirmatn-Variable.woff2") format("woff2");
            font-weight: 100 900;
            font-display: swap;
        }
        :root {
            --bg: #f2f3f1; --card: #fff; --ink: #22272a; --muted: #626d71; --line: #dfe3df;
            --brand: #f26322; --soft: #fff1e6; --glow: rgba(242, 99, 34, .18);
        }
        html[data-theme="dark"] {
            --bg: #141a20; --card: #1d242c; --ink: #f1f4f7; --muted: #aebbc9; --line: #43505d;
            --brand: #e0561a; --soft: #3b2c23; --glow: rgba(224, 86, 26, .22); color-scheme: dark;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 18px; padding: 24px 16px; font-family: XPointFa, Tahoma, sans-serif; line-height: 1.9; color: var(--muted);
            background: radial-gradient(60rem 30rem at 85% -10%, var(--glow), transparent 60%),
                        radial-gradient(45rem 25rem at 0% 110%, var(--glow), transparent 60%), var(--bg);
        }
        .card {
            width: 100%; max-width: 600px; text-align: center; background: var(--card); border: 1px solid var(--line);
            border-radius: 28px; padding: 40px 28px 34px; box-shadow: 0 22px 60px rgba(20, 30, 25, .14);
        }
        .logo { max-width: 170px; max-height: 60px; }
        .logo-dark { display: none; }
        html[data-theme="dark"] .logo-light { display: none; }
        html[data-theme="dark"] .logo-dark { display: inline; }
        .gears { width: 150px; height: 120px; margin: 22px auto 6px; display: block; color: var(--brand); }
        .gear { transform-box: fill-box; transform-origin: center; animation: spin 9s linear infinite; }
        .gear.small { animation-duration: 6s; animation-direction: reverse; opacity: .65; }
        @keyframes spin { to { transform: rotate(360deg); } }
        h1 { margin: 10px 0 8px; font-size: clamp(22px, 6vw, 30px); color: var(--ink); }
        p { margin: 0 auto; max-width: 430px; font-size: 15px; }
        .bar { height: 8px; margin: 28px auto 0; max-width: 360px; border-radius: 99px; background: var(--soft); overflow: hidden; }
        .bar span { display: block; width: 40%; height: 100%; border-radius: inherit; background: var(--brand); animation: slide 1.8s ease-in-out infinite; }
        @keyframes slide { from { transform: translateX(110%); } to { transform: translateX(-260%); } }
        .admin {
            font-size: 12px; color: var(--muted); text-decoration: none; border: 1px solid var(--line);
            background: var(--card); border-radius: 99px; padding: 4px 16px;
        }
        .admin:hover, .admin:focus-visible { border-color: var(--brand); color: var(--ink); }
        @media (prefers-reduced-motion: reduce) { .gear, .bar span { animation: none; } }
    </style>
</head>

<body>
    <main class="card">
        <img class="logo logo-light" src="<?= $base ?>build/img/xpoint-logo-light.png" alt="XPoint">
        <img class="logo logo-dark" src="<?= $base ?>build/img/xpoint-logo-dark.png" alt="XPoint">
        <svg class="gears" viewBox="0 0 150 120" aria-hidden="true">
            <g class="gear" fill="none" stroke="currentColor">
                <circle cx="58" cy="60" r="33" stroke-width="12" stroke-dasharray="12.96 12.96"/>
                <circle cx="58" cy="60" r="26" stroke-width="8"/>
                <circle cx="58" cy="60" r="9" stroke-width="5"/>
            </g>
            <g class="gear small" fill="none" stroke="currentColor">
                <circle cx="112" cy="34" r="19" stroke-width="9" stroke-dasharray="9.95 9.95"/>
                <circle cx="112" cy="34" r="14" stroke-width="6"/>
                <circle cx="112" cy="34" r="4" stroke-width="4"/>
            </g>
        </svg>
        <h1>سامانه در حال به‌روزرسانی است</h1>
        <p>در حال بهتر کردن سامانه هستیم. کمی بعد دوباره مراجعه کنید. از صبر شما سپاسگزاریم.</p>
        <div class="bar" aria-hidden="true"><span></span></div>
    </main>
    <a class="admin" href="<?= $base ?>login">ورود مدیر سیستم</a>
</body>

</html>
