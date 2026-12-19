<?php
if (!can('data_managment')) return;

require_once BASE_PATH . '/app/services/CustomerFormFields.php';
$customerFormFields = CustomerFormFields::all();

$visitLookupSections = [
    'reason' => ['title' => 'مدیریت دلایل مراجعه', 'add' => 'افزودن دلیل مراجعه', 'rows' => $visitReasonsRows ?? [], 'name' => 'reason_name'],
    'result' => ['title' => 'مدیریت نتایج مراجعه', 'add' => 'افزودن نتیجه مراجعه', 'rows' => $visitResultsRows ?? [], 'name' => 'result_name'],
];
?>
<div class="card mt-4">
    <div class="card-header fw-bold">تنظیم فیلدهای فرم مشتری</div>
    <div class="card-body">
        <p class="text-muted small mb-3">برای هر فیلد مشخص کنید در مودال «افزودن مشتری» نمایش داده شود یا نه، و اگر نمایش داده می‌شود پر کردنش ضروری باشد یا اختیاری. فیلد غیرفعال در مودال دیده نمی‌شود.</p>
        <form id="customerFormFieldsForm">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="table-responsive">
                <table class="table align-middle mb-3">
                    <thead class="table-light"><tr><th>فیلد</th><th class="text-center">فعال</th><th class="text-center">ضروری</th></tr></thead>
                    <tbody>
                        <?php foreach ($customerFormFields as $fieldKey => $field): ?>
                            <tr>
                                <td><?= htmlspecialchars($field['label']) ?></td>
                                <td class="text-center"><input class="form-check-input js-field-enabled" type="checkbox" name="fields[<?= $fieldKey ?>][enabled]" value="1" <?= $field['enabled'] ? 'checked' : '' ?> aria-label="فعال"></td>
                                <td class="text-center"><input class="form-check-input js-field-required" type="checkbox" name="fields[<?= $fieldKey ?>][required]" value="1" <?= $field['required'] ? 'checked' : '' ?> <?= $field['enabled'] ? '' : 'disabled' ?> aria-label="ضروری"></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-danger" id="customerFormFieldsSubmit">ذخیره‌ی تنظیمات</button>
        </form>
    </div>
</div>

<?php foreach ($visitLookupSections as $lookupKey => $section): ?>
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div class="fw-bold"><?= htmlspecialchars($section['title']) ?></div>
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#visitLookupModal"
                data-mode="create" data-lookup="<?= $lookupKey ?>" data-title="<?= htmlspecialchars($section['add']) ?>">
                <?= htmlspecialchars($section['add']) ?>
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:70px">#</th>
                            <th>عنوان</th>
                            <th style="width:100px">ترتیب</th>
                            <th style="width:120px">وضعیت</th>
                            <th style="width:220px" class="text-end">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($section['rows'] as $index => $row):
                            $item = htmlspecialchars(json_encode([
                                'id' => (int)$row['id'],
                                'name' => $row[$section['name']],
                                'is_active' => (int)$row['is_active'],
                                'sort_order' => (int)$row['sort_order'],
                            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($row[$section['name']]) ?></td>
                                <td><?= (int)$row['sort_order'] ?></td>
                                <td><?= $row['is_active'] ? '<span class="badge bg-success">فعال</span>' : '<span class="badge bg-secondary">غیرفعال</span>' ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal"
                                            data-bs-target="#visitLookupModal" data-mode="edit" data-lookup="<?= $lookupKey ?>"
                                            data-title="ویرایش <?= $lookupKey === 'reason' ? 'دلیل' : 'نتیجه' ?> مراجعه" data-item='<?= $item ?>'>ویرایش</button>
                                        <button class="btn btn-outline-danger" type="button" data-action="delete-visit-lookup"
                                            data-lookup="<?= $lookupKey ?>" data-id="<?= (int)$row['id'] ?>"
                                            data-name="<?= htmlspecialchars($row[$section['name']]) ?>">حذف</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$section['rows']): ?><tr><td colspan="5" class="text-center text-muted py-3">موردی ثبت نشده است.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<div class="modal fade" id="visitLookupModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="visitLookupForm">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">
                <input type="hidden" name="lookup" id="visitLookupKind">
                <input type="hidden" name="id" id="visitLookupId">
                <div class="modal-header">
                    <h5 id="visitLookupTitle">افزودن</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="visitLookupName">عنوان</label>
                        <input type="text" class="form-control" id="visitLookupName" name="name" maxlength="150" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="visitLookupSort">ترتیب نمایش (عدد کمتر = بالاتر)</label>
                        <input type="number" class="form-control" id="visitLookupSort" name="sort_order" value="100">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="visitLookupActive" name="is_active" value="1" checked>
                        <label class="form-check-label" for="visitLookupActive">فعال</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary" id="visitLookupSubmit">ذخیره</button>
                </div>
            </form>
        </div>
    </div>
</div>
