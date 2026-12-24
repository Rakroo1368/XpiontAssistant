<?php
require_once BASE_PATH . '/app/views/includes/header.php';

function event_detail_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$event = $detail['event'];
$selectedParticipantIds = array_map('intval', array_column($detail['participants'], 'id'));
$selectedTaskIds = array_map('intval', array_column($detail['tasks'], 'id'));
$occurredValue = '';
if (!empty($event['occurred_at'])) {
    $occurredValue = substr((string)$event['occurred_at'], 0, 16);
    $occurredDisplay = function_exists('jdate') ? jdate('Y/m/d H:i', strtotime($event['occurred_at'])) : $occurredValue;
}
?>
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h2 class="mb-1"><?= event_detail_h($event['title']) ?></h2>
            <div class="text-muted">ثبت‌کننده: <?= event_detail_h($event['creator_name']) ?> · <?= event_detail_h(function_exists('jdate') ? jdate('Y/m/d H:i', strtotime($event['occurred_at'])) : $event['occurred_at']) ?></div>
        </div>
        <a href="<?= BASE_URL ?>events" class="btn btn-outline-secondary">بازگشت به فهرست</a>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4"><strong>نوع:</strong> <?= event_detail_h($event['event_type'] ?: '—') ?></div>
                <div class="col-md-4"><strong>منطقه:</strong> <?= event_detail_h($event['region_name'] ?: '—') ?></div>
                <div class="col-md-4"><strong>شعبه:</strong> <?= event_detail_h($event['branch_name'] ?: '—') ?></div>
                <div class="col-md-4"><strong>واحد ثبت‌کننده:</strong> <?= event_detail_h($event['unit_name'] ?: '—') ?></div>
                <div class="col-md-4"><strong>قرارداد مرتبط:</strong> <?= event_detail_h($event['contract_name'] ?: '—') ?></div>
                <div class="col-md-4"><strong>محل:</strong> <?= event_detail_h($event['location_text'] ?: '—') ?></div>
                <div class="col-12"><strong>شرح و نتیجه:</strong><div class="mt-2" style="white-space:pre-wrap"><?= event_detail_h($event['description'] ?? '') ?></div></div>
            </div>
        </div>
    </div>

    <?php if ($detail['is_creator'] || !empty($detail['is_superior'])): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white"><strong>افراد مرتبط</strong></div>
        <div class="card-body">
            <?php if (!$detail['participants']): ?>
                <span class="text-muted">فردی به‌عنوان مشارکت‌کننده ثبت نشده است.</span>
            <?php else: ?>
                <?= implode('، ', array_map(static fn($person) => event_detail_h($person['full_name']), $detail['participants'])) ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white"><strong>تسک‌های مرتبط</strong></div>
        <div class="card-body">
            <?php if (!$detail['tasks']): ?>
                <span class="text-muted">این ایونت به تسکی مرتبط نشده است.</span>
            <?php else: ?>
                <ul class="mb-0">
                    <?php foreach ($detail['tasks'] as $linkedTask): ?>
                        <li><a href="<?= BASE_URL ?>tasks/detail?id=<?= (int)$linkedTask['id'] ?>"><?= event_detail_h($linkedTask['title']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white"><strong>پیوست‌های ایونت</strong></div>
        <div class="card-body">
            <?php if ($eventAttachments): ?>
                <ul>
                    <?php foreach ($eventAttachments as $attachment): ?>
                        <li><a href="<?= BASE_URL ?>work-attachments/download?id=<?= (int)$attachment['id'] ?>"><?= event_detail_h($attachment['original_name']) ?></a> <small class="text-muted">(<?= number_format((int)$attachment['file_size']) ?> بایت)</small></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="text-muted mb-2">فایلی به ایونت پیوست نشده است.</div>
            <?php endif; ?>
            <?php if ($detail['is_creator']): ?>
            <form class="eventAttachmentUpload" enctype="multipart/form-data">
                <input type="hidden" name="_csrf_token" value="<?= event_detail_h($csrf) ?>">
                <input type="hidden" name="owner_type" value="event">
                <input type="hidden" name="owner_id" value="<?= (int)$event['id'] ?>">
                <input class="form-control mb-2" type="file" name="attachments[]" multiple>
                <button class="btn btn-outline-primary btn-sm" type="submit">بارگذاری فایل</button>
                <span class="text-muted ms-2 uploadMessage" role="status"></span>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($detail['can_edit']): ?>
    <button class="btn btn-primary mb-3" type="button" data-bs-toggle="modal" data-bs-target="#eventEditModal">ویرایش ایونت</button>
    <div class="modal fade" id="eventEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">ویرایش ایونت</h5>
                    <button type="button" class="btn-close ms-0" data-bs-dismiss="modal" aria-label="بستن"></button>
                </div>
                <div class="modal-body">
            <form id="eventEditForm">
                <input type="hidden" name="_csrf_token" value="<?= event_detail_h($csrf) ?>">
                <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="editEventTitle">عنوان</label>
                        <input class="form-control" id="editEventTitle" name="title" maxlength="200" required value="<?= event_detail_h($event['title']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="editEventType">نوع فعالیت</label>
                        <input class="form-control" id="editEventType" name="event_type" maxlength="80" value="<?= event_detail_h($event['event_type']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="editEventDate">تاریخ و ساعت وقوع</label>
                        <input class="form-control" type="text" id="editEventDatePicker" data-jdp data-jdp-target-value-input="#editEventDateGregorian" data-jdp-target-value-type="gregorian" required value="<?= event_detail_h($occurredDisplay) ?>" placeholder="تاریخ و ساعت شمسی">
                        <input type="hidden" id="editEventDateGregorian" name="occurred_at" value="<?= event_detail_h($occurredValue) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editEventRegion">منطقه</label>
                        <select class="form-select" id="editEventRegion" name="region_id">
                            <option value="">انتخاب نشده</option>
                            <?php foreach ($locations['regions'] as $region): ?>
                                <option value="<?= (int)$region['id'] ?>" <?= (int)$event['region_id'] === (int)$region['id'] ? 'selected' : '' ?>><?= event_detail_h($region['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editEventBranch">شعبه</label>
                        <select class="form-select" id="editEventBranch" name="branch_id">
                            <option value="">انتخاب نشده</option>
                            <?php foreach ($locations['branches'] as $branch): ?>
                                <option value="<?= (int)$branch['id'] ?>" <?= (int)$event['branch_id'] === (int)$branch['id'] ? 'selected' : '' ?>><?= event_detail_h($branch['branch_name']) ?><?= $branch['region_name'] ? ' (' . event_detail_h($branch['region_name']) . ')' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="editEventContract">قرارداد مرتبط (اختیاری)</label>
                        <select class="form-select" id="editEventContract" name="contract_id">
                            <option value="">بدون اتصال به قرارداد</option>
                            <?php foreach ($contracts as $contract): ?>
                                <option value="<?= (int)$contract['id'] ?>" <?= (int)($event['contract_id'] ?? 0) === (int)$contract['id'] ? 'selected' : '' ?>>
                                    <?= event_detail_h($contract['organization_name']) ?>
                                    (<?= $contract['contract_type'] === 'national' ? 'سراسری' : event_detail_h($contract['region_name'] ?? '') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="editEventLocation">محل دقیق</label>
                        <input class="form-control" id="editEventLocation" name="location_text" maxlength="255" value="<?= event_detail_h($event['location_text']) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="editEventDescription">شرح و نتیجه</label>
                        <textarea class="form-control" id="editEventDescription" name="description" rows="4"><?= event_detail_h($event['description']) ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="editEventParticipants">افراد مرتبط</label>
                        <select class="form-select" id="editEventParticipants" name="participant_user_ids[]" multiple size="7">
                            <?php foreach ($participants as $person): ?>
                                <option value="<?= (int)$person['id'] ?>" <?= in_array((int)$person['id'], $selectedParticipantIds, true) ? 'selected' : '' ?>><?= event_detail_h($person['full_name']) ?> — <?= event_detail_h($person['role_name']) ?> — <?= event_detail_h($person['branch_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="editEventTasks">تسک‌های مرتبط</label>
                        <select class="form-select" id="editEventTasks" name="task_ids[]" multiple size="7">
                            <?php foreach ($eligibleTasks as $linkedTask): ?>
                                <option value="<?= (int)$linkedTask['id'] ?>" <?= in_array((int)$linkedTask['id'], $selectedTaskIds, true) ? 'selected' : '' ?>>#<?= (int)$linkedTask['id'] ?> — <?= event_detail_h($linkedTask['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit">ذخیره تغییرات</button>
                        <span id="eventEditMessage" class="text-muted ms-2" role="status"></span>
                    </div>
                </div>
            </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white"><strong>حذف نرم ایونت</strong></div>
        <div class="card-body">
            <form id="eventDeleteForm">
                <input type="hidden" name="_csrf_token" value="<?= event_detail_h($csrf) ?>">
                <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                <label class="form-label" for="eventDeleteReason">دلیل حذف</label>
                <textarea class="form-control mb-2" id="eventDeleteReason" name="reason" rows="2" maxlength="2000" required></textarea>
                <button class="btn btn-outline-danger" type="submit">حذف نرم ایونت</button>
                <span id="eventDeleteMessage" class="text-muted ms-2" role="status"></span>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
(() => {
    async function submit(form, operation, messageId, confirmText) {
        if (confirmText && !window.confirm(confirmText)) return;
        const button = form.querySelector('button[type="submit"]');
        const message = document.getElementById(messageId);
        button.disabled = true;
        const body = new FormData(form);
        body.append('operation', operation);
        try {
            const response = await fetch('/events/ajax-handler', {method: 'POST', body, credentials: 'same-origin'});
            const result = await response.json();
            if (!result.success) throw new Error(result.message || 'عملیات انجام نشد.');
            message.textContent = result.message;
            if (operation === 'delete_event') window.location.href = '/events';
            else window.location.reload();
        } catch (error) {
            message.textContent = error.message;
            button.disabled = false;
        }
    }


    document.querySelectorAll('.eventAttachmentUpload').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const message = form.querySelector('.uploadMessage');
            button.disabled = true;
            try {
                const response = await fetch('/work-attachments/upload', {
                    method: 'POST', body: new FormData(form), credentials: 'same-origin'
                });
                const result = await response.json();
                if (!result.success) throw new Error(result.message || 'بارگذاری فایل انجام نشد.');
                message.textContent = result.message;
                window.location.reload();
            } catch (error) {
                message.textContent = error.message;
                button.disabled = false;
            }
        });
    });

    const edit = document.getElementById('eventEditForm');
    if (edit) edit.addEventListener('submit', event => {
        event.preventDefault();
        submit(edit, 'update_event', 'eventEditMessage');
    });

    const remove = document.getElementById('eventDeleteForm');
    if (remove) remove.addEventListener('submit', event => {
        event.preventDefault();
        submit(remove, 'delete_event', 'eventDeleteMessage', 'ایونت به‌صورت نرم حذف می‌شود و سوابق آن حفظ خواهد شد. ادامه می‌دهید؟');
    });
})();
</script>

<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
