<?php
/**
 * Shared observer picker markup.
 * Expects: $observerPickerId (string), $observerPickerExisting (array of ['id'=>int,'label'=>string]),
 *          $observerPickerLock (bool), $csrf (string).
 */
$observerPickerId = $observerPickerId ?? 'taskObserverPicker';
$observerPickerExisting = $observerPickerExisting ?? [];
$observerPickerLock = !empty($observerPickerLock);
$pickerH = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<div class="border rounded p-3" id="<?= $pickerH($observerPickerId) ?>">
    <h6 class="mb-2">مطلعین (CC)</h6>
    <p class="text-muted small">
        مطلعین مسئول پاسخ‌گویی نیستند و فقط جزئیات و روند تسک را می‌بینند. نوع را انتخاب کنید (سمت یا فرد)، موارد را از فهرست اول به «فهرست مطلعین» اضافه کنید.
        اعضای فعال هر سمت در لحظه ثبت ثابت می‌شوند؛ اگر فردی هم در سمت و هم در فهرست افراد باشد، فقط یک‌بار مطلع می‌شود.
    </p>
    <div class="alert alert-warning py-2 small d-none" data-role="lockedNote">
        مطلعین فعلی ترکیبی از سمت‌ها و افراد هستند و ویرایش جزئی ندارند. برای تغییر، دکمه «حذف مطلعین» را بزنید و دوباره انتخاب کنید.
    </div>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">واحدهای مجاز (اختیاری)</label>
            <select class="form-select" data-role="units" multiple size="6"></select>
            <div class="form-text">بدون انتخاب، همه واحدهای مجاز شما در نظر گرفته می‌شود.</div>
        </div>
        <div class="col-md-4">
            <div class="d-flex gap-2 mb-2">
                <select class="form-select" data-role="kind" aria-label="نوع مطلع">
                    <option value="role">سمت</option>
                    <option value="user">فرد</option>
                </select>
                <input class="form-control" type="search" data-role="search" placeholder="جست‌وجو">
            </div>
            <select class="form-select" data-role="source" multiple size="6" aria-label="فهرست سمت‌ها یا افراد"></select>
        </div>
        <div class="col-md-4">
            <label class="form-label">فهرست مطلعین</label>
            <select class="form-select" data-role="chosen" multiple size="6"></select>
            <div class="small text-muted mt-1" data-role="count"></div>
        </div>
        <div class="col-12 d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm" data-role="add">افزودن به فهرست</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-role="remove">حذف از لیست</button>
            <button type="button" class="btn btn-outline-danger btn-sm d-none" data-role="clear">حذف مطلعین</button>
        </div>
    </div>
    <div data-role="hidden"></div>
</div>
<script src="<?= defined('BASE_URL') ? $pickerH(BASE_URL) : '/' ?>build/js/pages/task-observer-picker.js"></script>
<script>
    TaskObserverPicker.init(document.getElementById(<?= json_encode($observerPickerId) ?>), {
        csrf: <?= json_encode((string)$csrf) ?>,
        existing: <?= json_encode(array_values($observerPickerExisting), JSON_UNESCAPED_UNICODE) ?>,
        lockExisting: <?= $observerPickerLock ? 'true' : 'false' ?>
    });
</script>
