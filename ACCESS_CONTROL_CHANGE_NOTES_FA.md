# تغییرات کنترل دسترسی

- `super-admin` فقط نقش ریشه ساختار سازمانی است و به‌تنهایی دسترسی سراسری ایجاد نمی‌کند.
- `full_system_access` فقط از `user_permissions` و فقط برای `users.id = 1` بررسی می‌شود.
- اعطا/حذف `full_system_access` از رابط کاربری و API عادی مسدود است؛ انتساب آن فقط از migration اختصاصی انجام می‌شود.
- `create_super_admin` مستقل است و فقط با انتساب مستقیم در `user_permissions` معتبر خواهد بود.
- `create_super_admin` و `full_system_access` به `role_permissions` قابل تخصیص نیستند.

## نصب

1. از دیتابیس و فایل‌های فعلی نسخه پشتیبان بگیرید.
2. فایل `database/migrations/2026_11_24_full_system_access.sql` را یک بار روی دیتابیس اجرا کنید.
3. فایل‌های داخل این بسته را با حفظ مسیر پوشه‌ها در پروژه جایگزین کنید.
4. در `app/views/auth/auth.php` مقدار `$_SESSION['branches'] === 'all'` برای کاربران فاقد `full_system_access` دیگر دسترسی سراسری ایجاد نمی‌کند؛ فقط آرایه‌ی شعب مجاز بررسی می‌شود.

## فایل نیازمند تطبیق نهایی

`AuthController.php` در ZIP اولیه نبود. توابع `can()` و `has_full_system_access()` مجوز کامل را مستقیم از دیتابیس بررسی می‌کنند و به permissionهای اولیه session وابسته نیستند؛ بااین‌حال باید خود `AuthController.php` بررسی شود تا هیچ کد دیگری خارج از `can_access_branch()` مقدار `branches = all` را به‌عنوان مجوز سراسری تفسیر نکند. لطفاً فایل کامل آن را جداگانه ارسال کنید.
