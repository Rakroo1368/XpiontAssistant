<?php
require_once BASE_PATH . '/app/views/includes/header.php';

function task_detail_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$task = $detail['task'];
$kindLabels = [
    'organizational' => 'تسک سازمانی',
    'personal_reminder' => 'یادآوری شخصی',
    'branch_reminder' => 'یادآوری هم‌شعبه‌ای',
];
$statusLabels = [
    'draft' => 'پیش‌نویس',
    'active' => 'در جریان',
    'awaiting_review' => 'در انتظار بررسی ثبت‌کننده',
    'closed' => 'بسته‌شده',
    'cancelled' => 'لغوشده',
];
$myPending = false;
foreach ($detail['recipients'] as $recipient) {
    if ($recipient['response_status'] === 'pending') $myPending = true;
}
?>
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h2 class="mb-1"><?= task_detail_h($task['title']) ?></h2>
            <div class="text-muted">
                <?= task_detail_h($kindLabels[$task['task_kind']] ?? $task['task_kind']) ?>
                · ثبت‌کننده: <?= task_detail_h($task['creator_name']) ?>
            </div>
        </div>
        <a href="<?= BASE_URL ?>tasks" class="btn btn-outline-secondary">بازگشت به فهرست</a>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3"><strong>وضعیت:</strong> <?= task_detail_h($statusLabels[$task['status']] ?? $task['status']) ?></div>
                <div class="col-md-3"><strong>اولویت:</strong> <?= task_detail_h(['normal'=>'عادی','important'=>'مهم','urgent'=>'فوری'][$task['priority']] ?? $task['priority']) ?></div>
                <div class="col-md-3"><strong>نوع ابلاغ:</strong> <?= $task['delivery_type'] === 'report' ? 'نیازمند گزارش' : 'صرفاً اطلاع‌رسانی' ?></div>
                <div class="col-md-3"><strong>مهلت:</strong> <?= $task['due_at'] ? task_detail_h(function_exists('jdate') ? jdate('Y/m/d H:i', strtotime($task['due_at'])) : $task['due_at']) : 'بدون مهلت' ?></div>
                <div class="col-12">
                    <strong>شرح:</strong>
                    <div class="mt-2" style="white-space:pre-wrap"><?= task_detail_h($task['description'] ?? '') ?></div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($detail['is_creator'] || !empty($detail['is_observer'])): ?>
    <?php
        $activeRecipients = array_values(array_filter($detail['recipients'], static fn($r) => !empty($r['is_active'])));
        $respondedRecipients = count(array_filter($activeRecipients, static fn($r) => $r['response_status'] === 'responded'));
        $pendingRecipients = count(array_filter($activeRecipients, static fn($r) => $r['response_status'] === 'pending'));
        $changedRecipients = count(array_filter($activeRecipients, static fn($r) => (int)($r['response_change_count'] ?? 0) > 0));
    ?>
    <div class="row g-2 mb-3">
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-2"><small class="text-muted">مخاطبان فعال</small><div class="fs-4 fw-bold"><?= number_format(count($activeRecipients)) ?></div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-2"><small class="text-muted">پاسخ‌داده</small><div class="fs-4 fw-bold"><?= number_format($respondedRecipients) ?></div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-2"><small class="text-muted">پاسخ‌نداده</small><div class="fs-4 fw-bold"><?= number_format($pendingRecipients) ?></div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-2"><small class="text-muted">دارای اصلاح پاسخ</small><div class="fs-4 fw-bold"><?= number_format($changedRecipients) ?></div></div></div></div>
    </div>
    <?php if ($detail['is_creator']): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div><strong>وضعیت پاسخ مخاطبان</strong><div class="text-muted small">برای مشاهده پاسخ‌ها، گفت‌وگوها و فعالیت‌های جدید هر مخاطب وارد صفحه مستقل شوید.</div></div>
            <a class="btn btn-primary" href="<?= BASE_URL ?>tasks/recipient-status?id=<?= (int)$task['id'] ?>">مشاهده وضعیت پاسخ مخاطبان</a>
        </div>
    </div>
    <?php else: ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white"><strong>وضعیت مخاطبان</strong></div>
        <div class="row g-2 p-3">
            <div class="col-md-6"><input class="form-control" type="search" id="taskDetailRecipientSearch" placeholder="جست‌وجوی مخاطب یا پاسخ‌دهنده"></div>
            <div class="col-md-3"><select class="form-select" id="taskDetailRecipientResponseFilter"><option value="">همه وضعیت‌های پاسخ</option><option value="pending">پاسخ نداده</option><option value="responded">پاسخ داده</option><option value="not_required">بدون نیاز به پاسخ</option></select></div>
            <div class="col-md-3"><select class="form-select" id="taskDetailRecipientExecutionFilter"><option value="">همه وضعیت‌های اجرا</option><option value="new">جدید</option><option value="tracking">در حال پیگیری</option><option value="in_progress">در حال انجام</option><option value="done">انجام‌شده</option></select></div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0 align-middle">
                <thead><tr><th>مخاطب</th><th>نوع</th><th>وضعیت پاسخ</th><th>وضعیت اجرا</th><th>پاسخ‌دهنده</th><th>زمان پاسخ</th></tr></thead>
                <tbody>
                <?php foreach ($detail['recipients'] as $recipient): ?>
                    <?php $recipientSearch = mb_strtolower(($recipient['recipient_name_snapshot'] ?? '') . ' ' . ($recipient['response_user_name'] ?? ''), 'UTF-8'); ?>
                    <tr class="taskDetailRecipientRow" role="button" tabindex="0"
                        data-recipient-id="<?= (int)$recipient['id'] ?>"
                        data-search="<?= task_detail_h($recipientSearch) ?>"
                        data-response="<?= task_detail_h($recipient['response_status']) ?>"
                        data-execution="<?= task_detail_h($recipient['execution_status']) ?>"
                        style="cursor:pointer">
                        <td><?= task_detail_h($recipient['recipient_name_snapshot'] ?: $recipient['recipient_branch_snapshot']) ?></td>
                        <td><?= $recipient['recipient_type'] === 'branch' ? 'شعبه مشترک' : 'فرد' ?></td>
                        <td><?= empty($recipient['is_active']) ? 'از مخاطبان حذف شده' : ($recipient['response_status'] === 'responded' ? 'پاسخ داده' : ($recipient['response_status'] === 'not_required' ? 'نیازی به پاسخ نیست' : 'پاسخ نداده')) ?></td>
                        <td><?= task_detail_h(['new'=>'جدید','tracking'=>'در حال پیگیری','in_progress'=>'در حال انجام','done'=>'انجام‌شده'][$recipient['execution_status']] ?? $recipient['execution_status']) ?></td>
                        <td><?= task_detail_h($recipient['response_user_name'] ?? '—') ?></td>
                        <td><?= !empty($recipient['first_responded_at']) && function_exists('jdate') ? task_detail_h(jdate('Y/m/d H:i', strtotime($recipient['first_responded_at']))) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3">
            <small class="text-muted" id="taskDetailRecipientPageInfo"></small>
            <div class="btn-group" dir="ltr">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="taskDetailRecipientPrev">قبلی</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="taskDetailRecipientNext">بعدی</button>
            </div>
        </div>
        <div class="px-3 pb-3 text-muted small">برای مشاهده پاسخ‌ها و گفت‌وگوی یک مخاطب، ردیف او را انتخاب کنید.</div>
    </div>
    <?php endif; ?>
    <?php if ($detail['is_creator'] && !empty($detail['observers'])): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white"><strong>مطلعین تسک</strong></div>
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($detail['observers'] as $observer): ?>
                    <span class="badge bg-light text-dark border">
                        <?= task_detail_h($observer['observer_name_snapshot']) ?>
                        (<?= task_detail_h($observer['observer_role_snapshot'] ?: 'بدون سمت') ?>)
                        — <?= $observer['observer_type'] === 'hierarchical' ? 'سلسله‌مراتبی' : ($observer['observer_type'] === 'both' ? 'انتخابی و سلسله‌مراتبی' : 'انتخابی') ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <?php if (!empty($detail['can_edit'])): ?>
    <?php
        $taskDueValue = !empty($task['due_at']) ? substr((string)$task['due_at'], 0, 16) : '';
        $taskDueDisplay = !empty($task['due_at']) && function_exists('jdate') ? jdate('Y/m/d H:i', strtotime($task['due_at'])) : $taskDueValue;
        $hasBranchAudience = !empty($currentBranchIds);
        $editMode = $task['task_kind'] === 'branch_reminder' || $task['task_kind'] === 'personal_reminder'
            ? 'reminders'
            : ($hasBranchAudience ? 'branches' : 'individuals');
    ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white"><strong>ویرایش تسک و مخاطبان</strong></div>
        <div class="card-body">
            <form id="taskEditForm">
                <input type="hidden" name="_csrf_token" value="<?= task_detail_h($csrf) ?>">
                <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                <input type="hidden" name="task_kind" value="<?= task_detail_h($task['task_kind']) ?>">
                <input type="hidden" name="observers_present" value="1">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="editTaskTitle">عنوان</label>
                        <input class="form-control" id="editTaskTitle" name="title" maxlength="200" required value="<?= task_detail_h($task['title']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="editTaskPriority">اولویت</label>
                        <select class="form-select" id="editTaskPriority" name="priority">
                            <option value="normal" <?= $task['priority'] === 'normal' ? 'selected' : '' ?>>عادی</option>
                            <option value="important" <?= $task['priority'] === 'important' ? 'selected' : '' ?>>مهم</option>
                            <option value="urgent" <?= $task['priority'] === 'urgent' ? 'selected' : '' ?>>فوری</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="editTaskDue">مهلت</label>
                        <input class="form-control" type="text" id="editTaskDuePicker" data-jdp data-jdp-target-value-input="#editTaskDueGregorian" data-jdp-target-value-type="gregorian" value="<?= task_detail_h($taskDueDisplay) ?>" placeholder="تاریخ و ساعت شمسی" <?= $detail['snapshot'] ? 'readonly' : '' ?>>
                        <input type="hidden" id="editTaskDueGregorian" name="due_at" value="<?= task_detail_h($taskDueValue) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="editTaskDescription">شرح</label>
                        <textarea class="form-control" id="editTaskDescription" name="description" rows="3"><?= task_detail_h($task['description'] ?? '') ?></textarea>
                    </div>
                    <?php if ($task['task_kind'] === 'organizational'): ?>
                    <div class="col-md-4">
                        <input type="hidden" name="hierarchy_visibility" value="0">
                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" value="1" id="editHierarchyVisibility" name="hierarchy_visibility" <?= !empty($task['hierarchy_visibility']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="editHierarchyVisibility">اعلان سلسله‌مراتبی برای مدیران میانی</label>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="col-12">
                        <?php
                        $observerPickerId = 'editObserverPicker';
                        $observerPickerExisting = [];
                        foreach (($detail['observers'] ?? []) as $existingObserverRow) {
                            if (!in_array($existingObserverRow['observer_type'], ['selected', 'both'], true)) continue;
                            $observerPickerExisting[] = [
                                'id' => (int)$existingObserverRow['observer_user_id'],
                                'label' => trim((string)$existingObserverRow['observer_name_snapshot'] . ' — ' . ((string)$existingObserverRow['observer_role_snapshot'] ?: 'بدون سمت')),
                            ];
                        }
                        $observerPickerLock = true;
                        include BASE_PATH . '/app/views/tasks/_observer_picker.php';
                        ?>
                    </div>
                    <?php if ($task['task_kind'] === 'organizational' && !$detail['snapshot']): ?>
                    <div class="col-md-4">
                        <label class="form-label" for="editTargetUnit">واحد مقصد</label>
                        <select class="form-select" id="editTargetUnit" name="audience[unit_id]">
                            <?php foreach ($editAudienceUnits as $unit): ?>
                                <option value="<?= (int)$unit['id'] ?>" <?= (int)$unit['id'] === $currentTargetUnitId ? 'selected' : '' ?>><?= task_detail_h($unit['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php elseif ($task['task_kind'] === 'organizational'): ?>
                        <input type="hidden" name="audience[unit_id]" value="<?= (int)$currentTargetUnitId ?>">
                    <?php endif; ?>
                    <?php if ($task['task_kind'] === 'organizational'): ?>
                    <div class="col-md-4" id="editAudienceModeWrap">
                        <label class="form-label" for="editAudienceMode">نوع مخاطب</label>
                        <select class="form-select" id="editAudienceMode" name="audience[mode]" <?= $detail['snapshot'] ? 'disabled' : '' ?>>
                            <option value="individuals" <?= $editMode === 'individuals' ? 'selected' : '' ?>>افراد</option>
                            <option value="branches" <?= $editMode === 'branches' ? 'selected' : '' ?>>شعبه‌ها</option>
                        </select>
                    </div>
                    <?php else: ?>
                        <input type="hidden" name="audience[mode]" value="reminders">
                    <?php endif; ?>

                    <?php if ($detail['snapshot']): ?>
                        <?php foreach ($currentUserIds as $recipientId): ?>
                            <input type="hidden" name="audience[user_ids][]" value="<?= (int)$recipientId ?>">
                        <?php endforeach; ?>
                        <?php foreach ($currentBranchIds as $branchId): ?>
                            <input type="hidden" name="audience[branch_ids][]" value="<?= (int)$branchId ?>">
                        <?php endforeach; ?>
                        <input type="hidden" name="audience[mode]" value="<?= task_detail_h($editMode) ?>">
                        <div class="col-12"><div class="alert alert-info mb-0">به‌دلیل تثبیت snapshot نهایی، تغییر مهلت و مخاطبان قفل شده است؛ سایر مشخصات قابل ویرایش هستند.</div></div>
                    <?php else: ?>
                        <?php if ($task['task_kind'] !== 'personal_reminder'): ?>
                        <div class="col-md-6" id="editAudienceSearchWrap">
                            <label class="form-label" for="editAudienceSearch">جست‌وجوی نام فرد، سمت یا شعبه</label>
                            <input class="form-control" type="search" id="editAudienceSearch" placeholder="بخشی از نام را وارد کنید">
                        </div>
                        <div class="col-md-6" id="editTaskUsersWrap" <?= $editMode === 'branches' ? 'hidden' : '' ?>>
                            <label class="form-label" for="editTaskUsers">افراد</label>
                            <select class="form-select" id="editTaskUsers" name="audience[user_ids][]" multiple size="7" <?= $editMode === 'branches' ? 'disabled' : '' ?>>
                                <?php foreach ($editAudienceUsers as $person): ?>
                                    <option value="<?= (int)$person['id'] ?>" <?= in_array((int)$person['id'], $currentUserIds, true) ? 'selected' : '' ?>><?= task_detail_h($person['full_name']) ?> — <?= task_detail_h($person['role_name']) ?> — <?= task_detail_h($person['branch_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <?php if ($task['task_kind'] === 'organizational'): ?>
                        <div class="col-md-6" id="editTaskBranchesWrap" <?= $editMode !== 'branches' ? 'hidden' : '' ?>>
                            <label class="form-label" for="editTaskBranches">شعبه‌ها</label>
                            <select class="form-select" id="editTaskBranches" name="audience[branch_ids][]" multiple size="7" <?= $editMode !== 'branches' ? 'disabled' : '' ?>>
                                <?php foreach ($editAudienceBranches as $branch): ?>
                                    <option value="<?= (int)$branch['id'] ?>" <?= in_array((int)$branch['id'], $currentBranchIds, true) ? 'selected' : '' ?>><?= task_detail_h($branch['branch_name']) ?><?= $branch['region_name'] ? ' (' . task_detail_h($branch['region_name']) . ')' : '' ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <?php if ($task['task_kind'] === 'personal_reminder'): ?>
                            <input type="hidden" name="audience[user_ids][]" value="<?= (int)($_SESSION['user_id'] ?? 0) ?>">
                        <?php endif; ?>
                    <?php endif; ?>

                    <input type="hidden" name="branch_response_policy" value="any_member">

                    <div class="col-md-4">
                        <div class="form-check mt-4">
                            <input class="form-check-input" type="checkbox" id="editTaskPopup" name="popup_enabled" value="1" <?= !empty($task['popup_enabled']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="editTaskPopup">اعلان پاپ‌آپ هنگام ورود مخاطب</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit">ذخیره تغییرات تسک</button>
                        <span id="taskEditMessage" class="text-muted ms-2" role="status"></span>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($detail['is_creator'] || $detail['is_recipient']): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white"><strong>پیوست‌های تسک</strong></div>
        <div class="card-body">
            <?php if ($taskAttachments): ?>
                <ul>
                    <?php foreach ($taskAttachments as $attachment): ?>
                        <li><a href="<?= BASE_URL ?>work-attachments/download?id=<?= (int)$attachment['id'] ?>"><?= task_detail_h($attachment['original_name']) ?></a> <small class="text-muted">(<?= number_format((int)$attachment['file_size']) ?> بایت)</small></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="text-muted mb-2">فایلی به تسک پیوست نشده است.</div>
            <?php endif; ?>
            <?php if ($detail['is_creator']): ?>
            <form class="workAttachmentUpload" enctype="multipart/form-data">
                <input type="hidden" name="_csrf_token" value="<?= task_detail_h($csrf) ?>">
                <input type="hidden" name="owner_type" value="task">
                <input type="hidden" name="owner_id" value="<?= (int)$task['id'] ?>">
                <input class="form-control mb-2" type="file" name="attachments[]" multiple>
                <button class="btn btn-outline-primary btn-sm" type="submit">بارگذاری فایل</button>
                <span class="text-muted ms-2 uploadMessage" role="status"></span>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($detail['can_update_execution']): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white"><strong>به‌روزرسانی وضعیت اجرای کار</strong></div>
        <div class="card-body">
            <form id="taskExecutionStatusForm" class="row g-3 align-items-end">
                <input type="hidden" name="_csrf_token" value="<?= task_detail_h($csrf) ?>">
                <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                <?php if (count($detail['updateable_recipients']) === 1): ?>
                    <input type="hidden" name="recipient_id" value="<?= (int)$detail['updateable_recipients'][0]['id'] ?>">
                    <input type="hidden" id="singleExecutionStatus" value="<?= task_detail_h($detail['updateable_recipients'][0]['execution_status']) ?>">
                <?php else: ?>
                    <div class="col-md-5">
                        <label class="form-label" for="executionRecipient">مخاطب</label>
                        <select class="form-select" id="executionRecipient" name="recipient_id" required>
                            <?php foreach ($detail['updateable_recipients'] as $target): ?>
                                <option value="<?= (int)$target['id'] ?>" data-current-status="<?= task_detail_h($target['execution_status']) ?>"><?= $target['recipient_type'] === 'branch' ? 'شعبه: ' : 'فرد: ' ?><?= task_detail_h($target['recipient_name_snapshot'] ?: $target['recipient_branch_snapshot']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-md-4">
                    <label class="form-label" for="executionStatus">وضعیت اجرا</label>
                    <select class="form-select" id="executionStatus" name="execution_status" required>
                        <option value="new">جدید</option>
                        <option value="tracking">در حال پیگیری</option>
                        <option value="in_progress">در حال انجام</option>
                        <option value="done">انجام‌شده</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-primary" type="submit">ثبت وضعیت اجرا</button>
                </div>
                <div class="col-12"><span id="taskExecutionMessage" class="text-muted" role="status"></span></div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($detail['can_respond']): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white"><strong><?= $myPending ? 'ثبت گزارش' : 'ثبت گزارش تکمیلی' ?></strong></div>
        <div class="card-body">
            <form id="taskResponseForm">
                <input type="hidden" name="_csrf_token" value="<?= task_detail_h($csrf) ?>">
                <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                <?php if (count($detail['respondable_recipients']) === 1): ?>
                    <input type="hidden" name="recipient_id" value="<?= (int)$detail['respondable_recipients'][0]['id'] ?>">
                <?php elseif (count($detail['respondable_recipients']) > 1): ?>
                    <label class="form-label" for="taskResponseRecipient">این پاسخ از طرف کدام مخاطب ثبت می‌شود؟</label>
                    <select class="form-select mb-3" id="taskResponseRecipient" name="recipient_id" required>
                        <?php foreach ($detail['respondable_recipients'] as $responseTarget): ?>
                            <option value="<?= (int)$responseTarget['id'] ?>">
                                <?= $responseTarget['recipient_type'] === 'branch' ? 'شعبه: ' : 'فرد: ' ?>
                                <?= task_detail_h($responseTarget['recipient_name_snapshot'] ?: $responseTarget['recipient_branch_snapshot']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <label class="form-label" for="taskResponseKind">نوع ثبت</label>
                <select class="form-select mb-3" id="taskResponseKind" name="response_kind"><option value="report">گزارش انجام کار</option><option value="question">سؤال یا درخواست توضیح</option></select>
                <label for="taskResponseText" class="form-label">متن پاسخ یا سؤال</label>
                <textarea class="form-control mb-3" id="taskResponseText" name="response_text" rows="5" maxlength="50000"></textarea>
                <label class="form-label" for="taskResponseFiles">فایل‌های گزارش (اختیاری)</label>
                <input class="form-control mb-3" type="file" id="taskResponseFiles" name="attachments[]" multiple>
                <button class="btn btn-primary" type="submit" id="taskResponseSubmit">ثبت پاسخ</button>
                <span id="taskResponseMessage" class="text-muted ms-2" role="status"></span>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if (($detail['responses'] && (!$detail['is_creator'] || !empty($detail['is_observer']))) || !empty($detail['is_observer'])): ?>
    <div class="card shadow-sm mb-3" id="taskObserverResponseSection">
        <div class="card-header bg-white"><strong>پاسخ‌ها و ایونت‌های مخاطبان</strong></div>
        <div class="card-body">
            <div class="small text-muted mb-2" id="taskSelectedRecipientLabel">ابتدا یک مخاطب را از جدول وضعیت مخاطبان انتخاب کنید.</div>
            <div class="row g-2 mb-3">
                <div class="col-md-8"><input type="search" class="form-control" id="taskResponseSearch" placeholder="جست‌وجوی پاسخ‌دهنده یا متن پاسخ"></div>
                <div class="col-md-4"><select class="form-select" id="taskResponseKindFilter"><option value="">همه انواع پاسخ</option><option value="report">گزارش</option><option value="question">سؤال</option></select></div>
            </div>
            <div id="taskResponseList">
            <?php if (!$detail['responses']): ?><div class="text-muted">برای این تسک هنوز پاسخی ثبت نشده است.</div><?php endif; ?>
            <?php foreach ($detail['responses'] as $response): ?>
                <?php $responseSearch = mb_strtolower(($response['submitter_name'] ?? '') . ' ' . ($response['response_text'] ?? ''), 'UTF-8'); ?>
                <div class="taskResponseCard border-bottom pb-3 mb-3" data-recipient-id="<?= (int)$response['task_recipient_id'] ?>" data-search="<?= task_detail_h($responseSearch) ?>" data-kind="<?= task_detail_h($response['response_kind'] ?? 'report') ?>">
                    <div class="d-flex justify-content-between flex-wrap gap-2 text-muted small mb-2">
                        <span><?= task_detail_h($response['submitter_name']) ?></span>
                        <span><?= function_exists('jdate') ? task_detail_h(jdate('Y/m/d H:i', strtotime($response['created_at']))) : task_detail_h($response['created_at']) ?></span>
                    </div>
                    <div class="mb-2"><span class="badge bg-<?= ($response['response_kind'] ?? 'report') === 'question' ? 'warning text-dark' : 'secondary' ?>"><?= ($response['response_kind'] ?? 'report') === 'question' ? 'سؤال مخاطب' : 'گزارش مخاطب' ?></span></div>
                    <div style="white-space:pre-wrap"><?= task_detail_h($response['response_text']) ?></div>
                    <?php if (!empty($response['events'])): ?>
                        <div class="mt-2"><strong>ایونت‌های متصل:</strong><ul><?php foreach ($response['events'] as $linkedEvent): ?><li><a href="<?= BASE_URL ?>events/detail?id=<?= (int)$linkedEvent['event_id'] ?>"><?= task_detail_h($linkedEvent['title']) ?></a> — <?= function_exists('jdate') ? task_detail_h(jdate('Y/m/d H:i', strtotime($linkedEvent['occurred_at']))) : task_detail_h($linkedEvent['occurred_at']) ?></li><?php endforeach; ?></ul></div>
                    <?php endif; ?>
                    <?php if (!empty($response['comments'])): ?>
                        <div class="mt-3 border rounded p-2"><strong>گفت‌وگو درباره پاسخ</strong>
                            <?php foreach ($response['comments'] as $comment): ?>
                                <div class="border-top mt-2 pt-2"><strong><?= task_detail_h($comment['author_name']) ?></strong> <small class="text-muted"><?= function_exists('jdate') ? task_detail_h(jdate('Y/m/d H:i', strtotime($comment['created_at']))) : task_detail_h($comment['created_at']) ?></small><div><?= nl2br(task_detail_h($comment['comment_text'])) ?></div></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($detail['is_creator']): ?>
                        <form class="responseCommentForm mt-3">
                            <input type="hidden" name="_csrf_token" value="<?= task_detail_h($csrf) ?>">
                            <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                            <input type="hidden" name="response_id" value="<?= (int)$response['id'] ?>">
                            <label class="form-label">پاسخ / توضیح ثبت‌کننده</label>
                            <textarea class="form-control mb-2" name="comment_text" rows="2" maxlength="5000" required></textarea>
                            <button class="btn btn-sm btn-outline-primary" type="submit">ثبت توضیح</button>
                            <span class="text-muted ms-2 responseCommentMessage" role="status"></span>
                        </form>
                    <?php endif; ?>
                    <?php if (can('create_events') && ((int)$response['submitted_by'] === (int)($_SESSION['user_id'] ?? 0) || $detail['is_creator'])): ?>
                        <details class="mt-3"><summary class="text-primary" style="cursor:pointer">ثبت ایونت مرتبط با این پاسخ</summary>
                            <form class="responseEventForm mt-2">
                                <input type="hidden" name="_csrf_token" value="<?= task_detail_h($csrf) ?>">
                                <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                                <input type="hidden" name="response_id" value="<?= (int)$response['id'] ?>">
                                <div class="row g-2 mb-2">
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1" for="responseEventUnit<?= (int)$response['id'] ?>">واحد</label>
                                        <select class="form-select form-select-sm" id="responseEventUnit<?= (int)$response['id'] ?>" name="unit_id">
                                            <option value="">انتخاب واحد</option>
                                            <?php foreach (($eventLocationOptions['units'] ?? []) as $eventUnit): ?>
                                                <option value="<?= (int)$eventUnit['id'] ?>"><?= task_detail_h($eventUnit['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1" for="responseEventRegion<?= (int)$response['id'] ?>">منطقه</label>
                                        <select class="form-select form-select-sm responseEventRegion" id="responseEventRegion<?= (int)$response['id'] ?>" name="region_id">
                                            <option value="">انتخاب منطقه</option>
                                            <?php foreach (($eventLocationOptions['regions'] ?? []) as $eventRegion): ?>
                                                <option value="<?= (int)$eventRegion['id'] ?>"><?= task_detail_h($eventRegion['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1" for="responseEventBranch<?= (int)$response['id'] ?>">شعبه</label>
                                        <select class="form-select form-select-sm responseEventBranch" id="responseEventBranch<?= (int)$response['id'] ?>" name="branch_id" data-branch-scoped="<?= $eventBranchScoped ? '1' : '0' ?>">
                                            <option value="">انتخاب شعبه</option>
                                            <?php foreach (($eventLocationOptions['branches'] ?? []) as $eventBranch): ?>
                                                <option value="<?= (int)$eventBranch['id'] ?>" data-region-id="<?= (int)($eventBranch['region_id'] ?? 0) ?>"><?= task_detail_h($eventBranch['branch_name']) ?><?= !empty($eventBranch['region_name']) ? ' — ' . task_detail_h($eventBranch['region_name']) : '' ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <input class="form-control mb-2" name="event_title" maxlength="200" placeholder="عنوان ایونت" required>
                                <input class="form-control mb-2" type="text" data-jdp data-jdp-target-value-input="#responseEventDateGregorian<?= (int)$response['id'] ?>" data-jdp-target-value-type="gregorian" placeholder="تاریخ و ساعت شمسی" required>
                                <input type="hidden" id="responseEventDateGregorian<?= (int)$response['id'] ?>" name="occurred_at">
                                <input class="form-control mb-2" name="location_text" maxlength="255" placeholder="محل فعالیت">
                                <textarea class="form-control mb-2" name="event_description" rows="2" placeholder="شرح فعالیت"></textarea>
                                <button class="btn btn-sm btn-outline-success" type="submit">ثبت ایونت و اتصال به پاسخ</button>
                                <span class="text-muted ms-2 responseEventMessage" role="status"></span>
                            </form>
                        </details>
                    <?php endif; ?>
                    <?php if (!empty($responseAttachments[(int)$response['id']])): ?>
                        <div class="mt-2"><strong>پیوست‌ها:</strong>
                            <ul>
                                <?php foreach ($responseAttachments[(int)$response['id']] as $attachment): ?>
                                    <li><a href="<?= BASE_URL ?>work-attachments/download?id=<?= (int)$attachment['id'] ?>"><?= task_detail_h($attachment['original_name']) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    <?php if ((int)$response['submitted_by'] === (int)($_SESSION['user_id'] ?? 0)): ?>
                        <form class="workAttachmentUpload mt-2" enctype="multipart/form-data">
                            <input type="hidden" name="_csrf_token" value="<?= task_detail_h($csrf) ?>">
                            <input type="hidden" name="owner_type" value="task_response">
                            <input type="hidden" name="owner_id" value="<?= (int)$response['id'] ?>">
                            <input class="form-control form-control-sm mb-2" type="file" name="attachments[]" multiple>
                            <button class="btn btn-outline-secondary btn-sm" type="submit">پیوست فایل به پاسخ</button>
                            <span class="text-muted ms-2 uploadMessage" role="status"></span>
                        </form>
                    <?php endif; ?>
                    <?php if (!empty($response['supersedes_response_id'])): ?>
                        <small class="text-muted">این پاسخ، نسخه اصلاح‌شده پاسخ قبلی است.</small>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <small class="text-muted" id="taskResponsePageInfo"></small>
                <div class="btn-group" dir="ltr">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="taskResponsePrev">قبلی</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="taskResponseNext">بعدی</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($detail['is_creator'] && $detail['snapshot'] && $detail['snapshot_items']): ?>
    <?php
        $snapshotExecLabels = ['new' => 'جدید', 'tracking' => 'در حال پیگیری', 'in_progress' => 'در حال انجام', 'done' => 'انجام‌شده'];
        $snapshotRespLabels = ['pending' => 'بدون پاسخ', 'responded' => 'پاسخ داده', 'not_required' => 'نیاز به پاسخ ندارد'];
    ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white"><strong>ایجاد تسک جدید بر اساس وضعیت مخاطبان در زمان بستن</strong></div>
        <div class="card-body">
            <p class="text-muted">وضعیت مخاطبان در زمان <?= function_exists('jdate') ? task_detail_h(jdate('Y/m/d H:i', strtotime($detail['snapshot']['snapshot_at']))) : task_detail_h($detail['snapshot']['snapshot_at']) ?> ثبت شده است. مخاطبان را با فیلتر وضعیت انتخاب کنید و برای هر گروه یک تسک «مرحله بعد» یا «پیگیری» جداگانه بسازید؛ این کار را می‌توانید برای گروه‌های دیگر دوباره تکرار کنید.</p>
            <form id="taskFollowUpForm">
                <input type="hidden" name="_csrf_token" value="<?= task_detail_h($csrf) ?>">
                <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                <input type="hidden" name="original_title" value="<?= task_detail_h($task['title']) ?>">
                <div class="row g-3 mb-3">
                    <div class="col-12">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="purpose" id="followUpPurposeNext" value="next_stage">
                            <label class="form-check-label" for="followUpPurposeNext">مرحله بعد (برای انجام‌دهندگان)</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="purpose" id="followUpPurposeFollowup" value="followup" checked>
                            <label class="form-check-label" for="followUpPurposeFollowup">پیگیری (برای انجام‌ندادگان)</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="followUpTitle">عنوان تسک جدید</label>
                        <input class="form-control" id="followUpTitle" name="title" maxlength="200" value="<?= task_detail_h('پیگیری: ' . $task['title']) ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="followUpPriority">اولویت</label>
                        <select class="form-select" id="followUpPriority" name="priority">
                            <option value="important" selected>مهم</option>
                            <option value="urgent">فوری</option>
                            <option value="normal">عادی</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="followUpDue">مهلت جدید</label>
                        <input class="form-control" type="text" id="followUpDuePicker" data-jdp data-jdp-target-value-input="#followUpDueGregorian" data-jdp-target-value-type="gregorian" placeholder="تاریخ و ساعت شمسی">
                        <input type="hidden" id="followUpDueGregorian" name="due_at">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="followUpDescription">شرح تسک جدید</label>
                        <textarea class="form-control" id="followUpDescription" name="description" rows="2"></textarea>
                    </div>
                </div>
                <div class="row g-2 mb-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="snapshotRespFilter">وضعیت پاسخ</label>
                        <select class="form-select form-select-sm" id="snapshotRespFilter">
                            <option value="">همه</option>
                            <?php foreach ($snapshotRespLabels as $k => $label): ?><option value="<?= task_detail_h($k) ?>"><?= task_detail_h($label) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="snapshotExecFilter">وضعیت اجرا</label>
                        <select class="form-select form-select-sm" id="snapshotExecFilter">
                            <option value="">همه</option>
                            <?php foreach ($snapshotExecLabels as $k => $label): ?><option value="<?= task_detail_h($k) ?>"><?= task_detail_h($label) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="snapshotSelectVisible">انتخاب موارد نمایش‌داده‌شده</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="snapshotClearSelection">پاک‌کردن انتخاب</button>
                        <span class="small text-muted align-self-center" id="snapshotSelectedCount"></span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>انتخاب</th><th>مخاطب</th><th>نوع</th><th>وضعیت پاسخ</th><th>وضعیت اجرا</th><th>سمت</th><th>شعبه</th></tr></thead>
                        <tbody>
                        <?php foreach ($detail['snapshot_items'] as $item): ?>
                            <?php
                                $itemResp = $item['response_status'] ?? null;
                                $itemExec = $item['execution_status'] ?? null;
                                if ($itemResp === null && !empty($item['in_unanswered_list'])) { $itemResp = 'pending'; }
                            ?>
                            <tr class="snapshotItemRow" data-response="<?= task_detail_h((string)$itemResp) ?>" data-execution="<?= task_detail_h((string)$itemExec) ?>">
                                <td><input class="form-check-input snapshotItemCheck" type="checkbox" name="snapshot_item_ids[]" value="<?= (int)$item['id'] ?>"></td>
                                <td><?= task_detail_h($item['recipient_name_snapshot'] ?: $item['recipient_branch_snapshot']) ?></td>
                                <td><?= $item['recipient_type'] === 'branch' ? 'شعبه مشترک' : 'فرد' ?></td>
                                <td><?= task_detail_h($itemResp !== null ? ($snapshotRespLabels[$itemResp] ?? $itemResp) : '—') ?></td>
                                <td><?= task_detail_h($itemExec !== null ? ($snapshotExecLabels[$itemExec] ?? $itemExec) : '—') ?></td>
                                <td><?= task_detail_h($item['recipient_role_snapshot'] ?: '—') ?></td>
                                <td><?= task_detail_h($item['recipient_branch_snapshot'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <button class="btn btn-primary" type="submit">ساخت تسک جدید برای موارد انتخاب‌شده</button>
                <span id="taskFollowUpMessage" class="text-muted ms-2" role="status"></span>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($detail['followups'])): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white"><strong>تسک‌های جدید ایجادشده از این تسک</strong></div>
        <div class="card-body">
            <ul class="mb-0">
                <?php foreach ($detail['followups'] as $followup): ?>
                    <li><span class="badge bg-secondary"><?= ($followup['purpose'] ?? 'followup') === 'next_stage' ? 'مرحله بعد' : 'پیگیری' ?></span> <a href="<?= BASE_URL ?>tasks/detail?id=<?= (int)$followup['id'] ?>"><?= task_detail_h($followup['title']) ?></a> — <?= task_detail_h($statusLabels[$followup['status']] ?? $followup['status']) ?> — <?= function_exists('jdate') ? task_detail_h(jdate('Y/m/d H:i', strtotime($followup['created_at']))) : task_detail_h($followup['created_at']) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($detail['can_close'] || $detail['can_delete']): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-white"><strong>مدیریت تسک</strong></div>
        <div class="card-body">
            <?php if ($detail['can_reopen']): ?>
            <form id="taskReopenForm" class="mb-3">
                <input type="hidden" name="_csrf_token" value="<?= task_detail_h($csrf) ?>">
                <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                <label for="taskReopenReason" class="form-label">دلیل بازگشایی تسک (الزامی)</label>
                <textarea class="form-control mb-2" id="taskReopenReason" name="reason" rows="2" maxlength="2000" required></textarea>
                <button class="btn btn-warning" type="submit">بازگشایی تسک</button>
            </form>
            <?php endif; ?>
            <?php if ($detail['can_close']): ?>
            <form id="taskCloseForm" class="mb-3">
                <input type="hidden" name="_csrf_token" value="<?= task_detail_h($csrf) ?>">
                <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                <label for="taskCloseReason" class="form-label">دلیل بستن زودهنگام (در صورت وجود مخاطب پاسخ‌نداده الزامی است)</label>
                <textarea class="form-control mb-2" id="taskCloseReason" name="reason" rows="2" maxlength="2000"></textarea>
                <button class="btn btn-success" type="submit">بستن و نهایی‌کردن تسک</button>
            </form>
            <?php endif; ?>
            <?php if ($detail['can_delete']): ?>
            <form id="taskDeleteForm">
                <input type="hidden" name="_csrf_token" value="<?= task_detail_h($csrf) ?>">
                <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                <label for="taskDeleteReason" class="form-label">دلیل حذف نرم</label>
                <textarea class="form-control mb-2" id="taskDeleteReason" name="reason" rows="2" maxlength="2000" required></textarea>
                <button class="btn btn-outline-danger" type="submit">حذف نرم تسک</button>
            </form>
            <?php endif; ?>
            <div id="taskManageMessage" class="mt-2 text-muted" role="status"></div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
(() => {
    let selectedRecipientId = '';
    const recipientRows = Array.from(document.querySelectorAll('.taskDetailRecipientRow'));
    if (recipientRows.length) {
        const search = document.getElementById('taskDetailRecipientSearch');
        const responseFilter = document.getElementById('taskDetailRecipientResponseFilter');
        const executionFilter = document.getElementById('taskDetailRecipientExecutionFilter');
        const info = document.getElementById('taskDetailRecipientPageInfo');
        const prev = document.getElementById('taskDetailRecipientPrev');
        const next = document.getElementById('taskDetailRecipientNext');
        let page = 1;
        const size = 10;
        function renderRecipientRows() {
            const q = search.value.trim().toLocaleLowerCase('fa');
            const filtered = recipientRows.filter(row =>
                (!q || row.dataset.search.includes(q)) &&
                (!responseFilter.value || row.dataset.response === responseFilter.value) &&
                (!executionFilter.value || row.dataset.execution === executionFilter.value)
            );
            const pages = Math.max(1, Math.ceil(filtered.length / size));
            page = Math.min(page, pages);
            const start = (page - 1) * size;
            const visible = new Set(filtered.slice(start, start + size));
            recipientRows.forEach(row => row.classList.toggle('d-none', !visible.has(row)));
            info.textContent = filtered.length ? 'نمایش ' + (start + 1) + ' تا ' + Math.min(start + size, filtered.length) + ' از ' + filtered.length + ' مخاطب — صفحه ' + page + ' از ' + pages : 'مخاطبی پیدا نشد';
            prev.disabled = page <= 1 || !filtered.length;
            next.disabled = page >= pages || !filtered.length;
        }
        search.addEventListener('input', () => { page = 1; renderRecipientRows(); });
        responseFilter.addEventListener('change', () => { page = 1; renderRecipientRows(); });
        executionFilter.addEventListener('change', () => { page = 1; renderRecipientRows(); });
        prev.addEventListener('click', () => { page--; renderRecipientRows(); });
        next.addEventListener('click', () => { page++; renderRecipientRows(); });
        renderRecipientRows();
    }

    async function sendForm(form, operation, messageElement, confirmText) {
        if (confirmText && !window.confirm(confirmText)) return;
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        const body = new FormData(form);
        body.append('operation', operation);
        try {
            const response = await fetch('/tasks/ajax-handler', {method: 'POST', body, credentials: 'same-origin'});
            const result = await response.json();
            if (!result.success) throw new Error(result.message || 'عملیات انجام نشد.');
            messageElement.textContent = result.message;
            window.location.reload();
        } catch (error) {
            messageElement.textContent = error.message;
            button.disabled = false;
        }
    }


    document.querySelectorAll('.workAttachmentUpload').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const message = form.querySelector('.uploadMessage');
            button.disabled = true;
            const body = new FormData(form);
            try {
                const response = await fetch('/work-attachments/upload', {method: 'POST', body, credentials: 'same-origin'});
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

    const responseCards = Array.from(document.querySelectorAll('.taskResponseCard'));
    if (responseCards.length) {
        const search = document.getElementById('taskResponseSearch');
        const kind = document.getElementById('taskResponseKindFilter');
        const info = document.getElementById('taskResponsePageInfo');
        const prev = document.getElementById('taskResponsePrev');
        const next = document.getElementById('taskResponseNext');
        let page = 1;
        const size = 10;
        function renderResponses() {
            const q = search.value.trim().toLocaleLowerCase('fa');
            const hasRecipientPicker = recipientRows.length > 0;
            const filtered = responseCards.filter(card =>
                (!hasRecipientPicker || (selectedRecipientId !== '' && card.dataset.recipientId === selectedRecipientId)) &&
                (!q || card.dataset.search.includes(q)) &&
                (!kind.value || card.dataset.kind === kind.value)
            );
            const pages = Math.max(1, Math.ceil(filtered.length / size));
            page = Math.min(page, pages);
            const start = (page - 1) * size;
            const visible = new Set(filtered.slice(start, start + size));
            responseCards.forEach(card => card.classList.toggle('d-none', !visible.has(card)));
            info.textContent = !hasRecipientPicker
                ? (filtered.length ? 'نمایش ' + (start + 1) + ' تا ' + Math.min(start + size, filtered.length) + ' از ' + filtered.length + ' پاسخ و گفت‌وگوی شما' : 'هنوز پاسخی برای این تسک ثبت نکرده‌اید.')
                : (selectedRecipientId === '' ? 'برای نمایش پاسخ‌ها یک مخاطب را انتخاب کنید.' : (filtered.length ? 'نمایش ' + (start + 1) + ' تا ' + Math.min(start + size, filtered.length) + ' از ' + filtered.length + ' پاسخ — صفحه ' + page + ' از ' + pages : 'برای این مخاطب پاسخی ثبت نشده است'));
            prev.disabled = page <= 1 || !filtered.length;
            next.disabled = page >= pages || !filtered.length;
        }
        recipientRows.forEach(row => {
            row.addEventListener('click', () => {
                selectedRecipientId = row.dataset.recipientId || '';
                recipientRows.forEach(item => item.classList.toggle('table-active', item === row));
                const label = document.getElementById('taskSelectedRecipientLabel');
                if (label) label.textContent = 'نمایش پاسخ‌ها و گفت‌وگوی مخاطب: ' + row.cells[0].innerText.trim();
                page = 1;
                renderResponses();
                document.getElementById('taskObserverResponseSection')?.scrollIntoView({behavior:'smooth', block:'start'});
            });
            row.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); row.click(); }
            });
        });
        search.addEventListener('input', () => { page = 1; renderResponses(); });
        kind.addEventListener('change', () => { page = 1; renderResponses(); });
        prev.addEventListener('click', () => { page--; renderResponses(); });
        next.addEventListener('click', () => { page++; renderResponses(); });
        renderResponses();
    }

    const executionForm = document.getElementById('taskExecutionStatusForm');
    if (executionForm) {
        const executionStatus = document.getElementById('executionStatus');
        const executionRecipient = document.getElementById('executionRecipient');
        const singleExecutionStatus = document.getElementById('singleExecutionStatus');
        const syncExecutionStatus = () => {
            if (executionRecipient) {
                const option = executionRecipient.selectedOptions[0];
                if (option && option.dataset.currentStatus) executionStatus.value = option.dataset.currentStatus;
            } else if (singleExecutionStatus) {
                executionStatus.value = singleExecutionStatus.value;
            }
        };
        if (executionRecipient) executionRecipient.addEventListener('change', syncExecutionStatus);
        syncExecutionStatus();
        executionForm.addEventListener('submit', event => {
            event.preventDefault();
            sendForm(executionForm, 'update_execution_status', document.getElementById('taskExecutionMessage'));
        });
    }

    const responseForm = document.getElementById('taskResponseForm');
    if (responseForm) {
        responseForm.addEventListener('submit', event => {
            event.preventDefault();
            sendForm(responseForm, 'submit_response', document.getElementById('taskResponseMessage'));
        });
    }


    const editTaskForm = document.getElementById('taskEditForm');
    if (editTaskForm) {
        const modeSelect = document.getElementById('editAudienceMode');
        const usersSelect = document.getElementById('editTaskUsers');
        const branchesSelect = document.getElementById('editTaskBranches');
        const targetUnitSelect = document.getElementById('editTargetUnit');
        const audienceSearch = document.getElementById('editAudienceSearch');
        if (modeSelect) {
            modeSelect.addEventListener('change', () => {
                const branchesMode = modeSelect.value === 'branches';
                const usersWrap = document.getElementById('editTaskUsersWrap');
                const branchesWrap = document.getElementById('editTaskBranchesWrap');
                if (usersWrap) usersWrap.hidden = branchesMode;
                if (branchesWrap) branchesWrap.hidden = !branchesMode;
                if (usersSelect) usersSelect.disabled = branchesMode;
                if (branchesSelect) branchesSelect.disabled = !branchesMode;
                if (targetUnitSelect) targetUnitSelect.dispatchEvent(new Event('change'));
            });
        }
        const filterAudienceOptions = () => {
            const q = (audienceSearch?.value || '').trim().toLocaleLowerCase('fa');
            [usersSelect, branchesSelect].forEach(select => {
                if (!select) return;
                Array.from(select.options).forEach(option => {
                    option.hidden = !!q && !option.text.toLocaleLowerCase('fa').includes(q);
                });
            });
        };
        audienceSearch?.addEventListener('input', filterAudienceOptions);
        targetUnitSelect?.addEventListener('change', async () => {
            const body = new FormData();
            body.append('_csrf_token', editTaskForm.querySelector('[name="_csrf_token"]').value);
            body.append('operation', modeSelect?.value === 'branches' ? 'eligible_branches' : 'eligible_users');
            body.append('task_kind', 'organizational');
            body.append('unit_id', targetUnitSelect.value);
            try {
                const response = await fetch('/tasks/ajax-handler', {method:'POST', body, credentials:'same-origin'});
                const result = await response.json();
                if (!result.success) throw new Error(result.message || 'بارگذاری مخاطبان انجام نشد.');
                if (modeSelect?.value === 'branches') {
                    branchesSelect.innerHTML = '';
                    (result.branches || []).forEach(item => branchesSelect.add(new Option(item.branch_name + (item.region_name ? ' (' + item.region_name + ')' : ''), item.id)));
                } else {
                    usersSelect.innerHTML = '';
                    (result.users || []).forEach(item => usersSelect.add(new Option(item.full_name + ' — ' + item.role_name + ' — ' + item.branch_name, item.id)));
                }
                filterAudienceOptions();
            } catch (error) {
                document.getElementById('taskEditMessage').textContent = error.message;
            }
        });
        editTaskForm.addEventListener('submit', async event => {
            event.preventDefault();
            const button = editTaskForm.querySelector('button[type="submit"]');
            const message = document.getElementById('taskEditMessage');
            button.disabled = true;
            const body = new FormData(editTaskForm);
            body.append('operation', 'update_task');
            if (!body.has('hierarchy_visibility')) body.append('hierarchy_visibility', '0');
            try {
                const response = await fetch('/tasks/ajax-handler', {method: 'POST', body, credentials: 'same-origin'});
                const result = await response.json();
                if (!result.success) throw new Error(result.message || 'ویرایش تسک انجام نشد.');
                message.textContent = result.message;
                window.location.reload();
            } catch (error) {
                message.textContent = error.message;
                button.disabled = false;
            }
        });
    }

    document.querySelectorAll('.responseCommentForm').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const body = new FormData(form); body.append('operation', 'add_response_comment');
            const message = form.querySelector('.responseCommentMessage');
            try {
                const response = await fetch('/tasks/ajax-handler', {method:'POST', body, credentials:'same-origin'});
                const result = await response.json(); if (!result.success) throw new Error(result.message || 'ثبت توضیح انجام نشد.');
                message.textContent = result.message; window.location.reload();
            } catch(error) { message.textContent = error.message; }
        });
    });
    document.querySelectorAll('.responseEventForm').forEach(form => {
        const regionSelect = form.querySelector('.responseEventRegion');
        const branchSelect = form.querySelector('.responseEventBranch');
        if (regionSelect && branchSelect) {
            if (branchSelect.dataset.branchScoped === '1') branchSelect.required = true;
            const allBranchOptions = Array.from(branchSelect.options).slice(1).map(option => option.cloneNode(true));
            const refreshBranches = (selectedBranchId = '') => {
                const regionId = regionSelect.value;
                branchSelect.innerHTML = '<option value="">انتخاب شعبه</option>';
                allBranchOptions.forEach(option => {
                    if (!regionId || option.dataset.regionId === regionId) branchSelect.add(option.cloneNode(true));
                });
                if (selectedBranchId && Array.from(branchSelect.options).some(option => option.value === selectedBranchId)) {
                    branchSelect.value = selectedBranchId;
                }
            };
            regionSelect.addEventListener('change', () => refreshBranches());
            branchSelect.addEventListener('change', () => {
                const selected = branchSelect.selectedOptions[0];
                if (selected && selected.dataset.regionId) {
                    regionSelect.value = selected.dataset.regionId;
                    refreshBranches(branchSelect.value);
                }
            });
            if (branchSelect.dataset.branchScoped === '1') {
                regionSelect.addEventListener('change', () => {
                    if (regionSelect.value && !Array.from(branchSelect.options).some(option => option.dataset.regionId === regionSelect.value && option.value)) {
                        branchSelect.value = '';
                    }
                });
            }
        }
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const body = new FormData(form); body.append('operation', 'create_response_event');
            const message = form.querySelector('.responseEventMessage');
            try {
                const response = await fetch('/tasks/ajax-handler', {method:'POST', body, credentials:'same-origin'});
                const result = await response.json(); if (!result.success) throw new Error(result.message || 'ثبت ایونت انجام نشد.');
                message.textContent = result.message; window.location.reload();
            } catch(error) { message.textContent = error.message; }
        });
    });

    const followUpForm = document.getElementById('taskFollowUpForm');
    if (followUpForm) {
        const rows = Array.from(followUpForm.querySelectorAll('.snapshotItemRow'));
        const respFilter = document.getElementById('snapshotRespFilter');
        const execFilter = document.getElementById('snapshotExecFilter');
        const countLabel = document.getElementById('snapshotSelectedCount');
        const titleInput = document.getElementById('followUpTitle');
        const originalTitle = followUpForm.querySelector('[name="original_title"]').value;
        let titleEdited = false;
        titleInput.addEventListener('input', () => { titleEdited = true; });
        const updateCount = () => {
            countLabel.textContent = followUpForm.querySelectorAll('.snapshotItemCheck:checked').length + ' مورد انتخاب شده';
        };
        const applyFilter = () => {
            rows.forEach(row => {
                const okResp = !respFilter.value || row.dataset.response === respFilter.value;
                const okExec = !execFilter.value || row.dataset.execution === execFilter.value;
                row.hidden = !(okResp && okExec);
            });
        };
        respFilter.addEventListener('change', applyFilter);
        execFilter.addEventListener('change', applyFilter);
        document.getElementById('snapshotSelectVisible').addEventListener('click', () => {
            rows.forEach(row => { if (!row.hidden) row.querySelector('.snapshotItemCheck').checked = true; });
            updateCount();
        });
        document.getElementById('snapshotClearSelection').addEventListener('click', () => {
            rows.forEach(row => { row.querySelector('.snapshotItemCheck').checked = false; });
            updateCount();
        });
        followUpForm.addEventListener('change', event => {
            if (event.target.classList.contains('snapshotItemCheck')) updateCount();
            if (event.target.name === 'purpose' && !titleEdited) {
                titleInput.value = (event.target.value === 'next_stage' ? 'مرحله بعد: ' : 'پیگیری: ') + originalTitle;
            }
        });
        updateCount();
        followUpForm.addEventListener('submit', event => {
            event.preventDefault();
            sendForm(followUpForm, 'create_follow_up', document.getElementById('taskFollowUpMessage'), 'برای مخاطبان انتخاب‌شده یک تسک جدید ایجاد شود؟');
        });
    }

    const reopenForm = document.getElementById('taskReopenForm');
    if (reopenForm) {
        reopenForm.addEventListener('submit', event => {
            event.preventDefault();
            sendForm(reopenForm, 'reopen_task', document.getElementById('taskManageMessage'), 'تسک بازگشایی شود؟ فهرست نهایی پاسخ‌نداده‌ها تغییر نخواهد کرد.');
        });
    }

    const closeForm = document.getElementById('taskCloseForm');
    if (closeForm) {
        closeForm.addEventListener('submit', event => {
            event.preventDefault();
            sendForm(closeForm, 'close_task', document.getElementById('taskManageMessage'), 'آیا از بستن نهایی تسک مطمئن هستید؟ پس از بستن، پاسخ جدید پذیرفته نمی‌شود.');
        });
    }

    const deleteForm = document.getElementById('taskDeleteForm');
    if (deleteForm) {
        deleteForm.addEventListener('submit', event => {
            event.preventDefault();
            sendForm(deleteForm, 'delete_task', document.getElementById('taskManageMessage'), 'تسک به‌صورت نرم حذف می‌شود و سوابق پاسخ و پیوست‌ها نگه داشته می‌شوند. ادامه می‌دهید؟');
        });
    }
})();
</script>

<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
