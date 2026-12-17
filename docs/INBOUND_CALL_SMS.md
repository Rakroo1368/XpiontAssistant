# Automatic SMS for inbound calls

When a call is pushed by a call-center server (`api/calls/push.php`) and it is an **INBOUND** call, the caller can
automatically receive an SMS template that belongs to the caller's branch.

## Setup (once)
1. Run `database/migrations/2026_12_14_inbound_call_sms.sql`.
2. **SMS → Templates**: create a category whose usage is **«تماس ورودی»** (`inbound-call`); assign it to branches
   with the existing "category → branches" screen (no assignment = every branch).
3. Create templates in that category. Choose who each one is for:
   - *همه* – any caller, - *مشتری ثبت‌شده* – caller found in `customers_tb` (`{{Gender}} {{Name}}` → «آقا محمدی»),
   - *شماره‌ی ناشناس* – `{{Name}}` becomes «مشتری گرامی».
4. On the same page choose the **default SMS account** for this feature (nothing is sent without it).
5. **مدیریت مراکز تماس**: switch on «ارسال خودکار پیامک برای تماس‌های ورودی» for each call-center server.
6. Cron (every minute): `php cron/inbound_call_sms_worker.php 30`

## Rules
- Branch = queue of the call (`phone_queues`), otherwise the dialled extension (`phone_extensions`), same as call journeys.
- Only valid Iranian mobile numbers; the template is the newest active one of the branch for the caller's variant.
- One template is sent to one number once (`inbound_call_sms_log` UNIQUE template + phone). A **new template** is sent
  to the same number on its next call. A failed message (3 tries) is retried on the number's next call.
- `push.php` only queues; sending happens in the cron worker, so call ingestion is never slowed or broken by the SMS provider.
- Messages are stored in `sms_messages` (visible in SMS reports) with `sender_ip = 'inbound-call'`.
