<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';


?>
<!DOCTYPE html>
<html lang="fa">

<head>
    <meta charset="utf-8" />
    <title>ورود</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="برای شروع جلسه خود وارد شوید">

    <link href='<?= BASE_URL ?>build/img/favicon.png' type='image/x-icon' rel='icon' />
    <link href='<?= BASE_URL ?>build/img/favicon.png' type='image/x-icon' rel='shortcut icon' />

    <link rel="stylesheet" href="<?= BASE_URL ?>build/css/dashboard.min.rtl.css?ver=5.3.0" />
    <link rel="stylesheet" href="<?= BASE_URL ?>build/css/xpoint-theme.css">
    <script src="<?= BASE_URL ?>build/js/xpoint-theme.js"></script>


    <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
    <script src="//oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
    <script src="//oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
</head>

<body class="hold-transition login-page">
    <style>
    .login-page {
        background-image: url(<?= BASE_URL ?>build/img/header.webp);
        background-repeat: no-repeat;
        background-attachment: scroll;
        background-position: bottom center;
        -webkit-background-size: cover;
        -moz-background-size: cover;
        background-size: cover;
        -o-background-size: cover;
        color: #fff
    }

    .toast {
        position: fixed;
        top: -100px;
        left: 50%;
        transform: translateX(-50%);
        min-width: 280px;
        max-width: 90%;
        padding: 14px 20px;
        border-radius: 6px;
        font-size: 14px;
        color: #fff;
        text-align: center;
        z-index: 9999;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        transition: all 0.4s ease;
        opacity: 0;
    }

    /* نمایش */
    .toast.show {
        top: 20px;
        opacity: 1;
    }

    /* انواع پیام */
    .toast-success {
        background-color: #28a745;
    }

    .toast-error {
        background-color: #dc3545;
    }

    .toast-warning {
        background-color: #ffc107;
        color: #000;
    }

    .toast-info {
        background-color: #17a2b8;
    }
    </style>

    <div class="login-box">
        <div class="login-logo">
            <img class="logo-light" src="<?= BASE_URL ?>build/img/xpoint-logo-light.png" alt="مادیران">
            <img class="logo-dark" src="<?= BASE_URL ?>build/img/xpoint-logo-dark.png" alt="مادیران">
            </a>


            <!-- /.login-logo -->
            <div class="login-box-body">


                <p class="login-box-msg">ورود به سایت</p>
                <?php if ($flash = get_flash()): ?>
                <div id="toast" class="toast toast-<?= htmlspecialchars($flash['type']) ?>">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
                <?php endif; ?>
                <form method="post" accept-charset="utf-8">
                    <div style="display:none;">
                        <input type="hidden" name="_csrf_Token" autocomplete="off"
                            value="<?= $_SESSION['_csrf_token'] ?>" />
                    </div>
                    <div class="form-group text  required">
                        <input type="text" name="username" placeholder="نام کاربری  " class="form-control"
                            required="required" maxlength="150" id="username" value="" />
                    </div>
                    <div class="form-group password  required">
                        <input type="password" name="password" placeholder="کلمه عبور" class="form-control"
                            required="required" id="password" value="" />
                    </div>
                    <div class="form-group captcha" style="height:0px;">
                        <div id="captchaSignin" style="display: inline-block;"></div>
                    </div>

                    <button class="btn btn-primary btn-block btn-flat btn-captcha" id="invisibleCaptchaSignin"
                        type="submit">ورود</button>

                </form>
                <div class="social-auth-links text-center">




                </div>

                <br>


            </div>
            <!-- /.login-box-body -->
        </div>
        <!-- /.login-box -->

        <footer>
            <div class="container text-center">
            </div>
        </footer>




        <script src="<?= BASE_URL ?>build/js/ads.js"></script>
        <!-- <script src="<?= BASE_URL ?>build/js/dashboard.min.js"></script> -->


        <!-- <link rel="stylesheet" href="<?= BASE_URL ?>cloud_theme/css/morris.css" />
    <script src="<?= BASE_URL ?>cloud_theme/css/raphael-min.js"></script>
    <script src="https://rizy.ir/cloud_theme/css/morris.min.js"></script> -->



        <script>
        document.addEventListener("DOMContentLoaded", function() {
            const toast = document.getElementById("toast");
            if (!toast) return;

            // نمایش
            setTimeout(() => toast.classList.add("show"), 100);

            // مخفی شدن بعد از 2 ثانیه
            setTimeout(() => {
                toast.classList.remove("show");
            }, 2000);
        });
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