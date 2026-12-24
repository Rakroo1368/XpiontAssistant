<?php
require_once BASE_PATH . '/app/views/includes/header.php';
function task_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$taskKindLabels = [
    'organizational' => 'تسک سازمانی',
    'personal_reminder' => 'یادآوری شخصی',
    'branch_reminder' => 'یادآوری هم‌شعبه‌ای',
];
$statusLabels = [
    'draft' => 'پیش‌نویس',
    'active' => 'در جریان',
    'awaiting_review' => 'در انتظار بررسی',
    'closed' => 'بسته‌شده',
    'cancelled' => 'لغوشده',
];
?>
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="mb-1">تسک‌ها و یادآوری‌ها</h2>
            <div class="text-muted">ثبت و پیگیری کارهای سازمانی و یادآوری‌های شخصی</div>
        </div>
        <?php if ($canCreate): ?>
            <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#taskCreatePanel">
                ثبت تسک جدید
            </button>
        <?php endif; ?>
    </div>

    <?php if ($canCreate): ?>
        <section class="collapse mb-4" id="taskCreatePanel">
            <div class="card card-body shadow-sm">
                <h5 class="mb-3">اطلاعات تسک</h5>
                <form id="taskCreateForm">
                    <input type="hidden" name="_csrf_token" value="<?= task_h($csrf) ?>">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label" for="taskKind">نوع</label>
                            <select class="form-select" id="taskKind" name="task_kind">
                                <?php if (!empty($canCreateOrg)): ?><option value="organizational">تسک سازمانی</option>
                                <?php endif; ?>
                                <option value="personal_reminder">یادآوری شخصی</option>
                                <option value="branch_reminder">یادآوری هم‌شعبه‌ای</option>
                            </select>
                        </div>
                        <div class="col-md-3" id="taskDeliveryWrap">
                            <label class="form-label" for="taskDelivery">نوع ابلاغ</label>
                            <select class="form-select" id="taskDelivery" name="delivery_type">
                                <option value="report">نیازمند گزارش</option>
                                <option value="notice">صرفاً اطلاع‌رسانی</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="taskPriority">اولویت</label>
                            <select class="form-select" id="taskPriority" name="priority">
                                <option value="normal">عادی</option>
                                <option value="important">مهم</option>
                                <option value="urgent">فوری</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="taskDueAt" id="taskDueLabel">مهلت انجام</label>
                            <input class="form-control" type="text" id="taskDueAt" data-jdp
                                data-jdp-target-value-input="#taskDueAtGregorian" data-jdp-target-value-type="gregorian"
                                placeholder="تاریخ و ساعت شمسی">
                            <input type="hidden" id="taskDueAtGregorian" name="due_at">
                            <small class="text-muted d-none" id="taskDueReminderHint">پاپ‌آپ و اعلان یادآوری دقیقاً در همین
                                تاریخ و ساعت نمایش داده می‌شود.</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="taskTitle">عنوان</label>
                            <input class="form-control" type="text" id="taskTitle" name="title" maxlength="200" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="taskDescription">شرح</label>
                            <textarea class="form-control" id="taskDescription" name="description" rows="3"></textarea>
                        </div>
                        <div class="col-md-4" id="taskTargetUnitWrap">
                            <label class="form-label" for="taskTargetUnit">واحد مقصد</label>
                            <select class="form-select" id="taskTargetUnit" name="audience[unit_id]"></select>
                            <small class="text-muted">فقط واحد خودتان و واحدهایی که مجوز ارجاع مستقیم دارند نمایش داده
                                می‌شوند.</small>
                        </div>
                        <div class="col-md-4" id="taskAudienceSearchWrap">
                            <label class="form-label" for="taskAudienceSearch">جست‌وجوی نام فرد، سمت یا شعبه</label>
                            <input class="form-control" type="search" id="taskAudienceSearch"
                                placeholder="بخشی از نام را وارد کنید">
                        </div>
                        <div class="col-md-4" id="taskAudienceModeWrap">
                            <label class="form-label" for="taskAudienceMode">روش تعیین مخاطب</label>
                            <select class="form-select" id="taskAudienceMode" name="audience[mode]">
                                <option value="individuals">انتخاب افراد</option>
                                <option value="roles">بر اساس سمت</option>
                                <option value="all_people">تمام افراد واجد شرایط</option>
                                <option value="branches">انتخاب شعبه‌ها</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-none" id="taskRolesWrap">
                            <label class="form-label" for="taskRoles">سمت‌ها</label>
                            <select class="form-select" id="taskRoles" name="audience[role_ids][]" multiple
                                size="5"></select>
                            <small class="text-muted">در حالت سمت، خالی گذاشتن افراد یعنی همه افراد واجد شرایط آن
                                سمت‌ها.</small>
                        </div>
                        <div class="col-md-4" id="taskUsersWrap">
                            <label class="form-label" for="taskUsers">افراد</label>
                            <select class="form-select" id="taskUsers" name="audience[user_ids][]" multiple
                                size="6"></select>
                            <small class="text-muted">برای انتخاب چند نفر از کلید Ctrl استفاده کنید.</small>
                        </div>
                        <div class="col-md-4 d-none" id="taskBranchesWrap">
                            <label class="form-label" for="taskBranches">شعبه‌ها</label>
                            <select class="form-select" id="taskBranches" name="audience[branch_ids][]" multiple
                                size="6"></select>
                        </div>
                        <div class="col-md-4 d-none" id="taskBranchRolesWrap">
                            <label class="form-label" for="taskBranchRoles">سمت‌های پاسخ‌دهنده در شعبه</label>
                            <select class="form-select" id="taskBranchRoles" name="audience[branch_role_ids][]" multiple
                                size="5"></select>
                            <small class="text-muted">فقط افرادی با این سمت‌ها در شعبه مخاطب‌اند. پاسخ یک یا چند نفر، به‌نام
                                شعبه (یک مخاطب) ثبت می‌شود.</small>
                        </div>
                        <div class="col-md-4" id="taskPopupWrap">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" value="1" id="taskPopupEnabled"
                                    name="popup_enabled">
                                <label class="form-check-label" for="taskPopupEnabled" id="taskPopupLabel">اعلان پاپ‌آپ
                                    هنگام ورود مخاطب</label>
                            </div>
                        </div>
                        <div class="col-md-4 d-none" id="reminderAllWrap">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" value="1" id="reminderAllPeople"
                                    name="audience[all_people]">
                                <label class="form-check-label" for="reminderAllPeople">ارسال یادآوری به همه هم‌شعبه‌ای‌های
                                    واجد شرایط</label>
                            </div>
                        </div>
                        <div class="col-md-4 d-none" id="taskBranchPolicyWrap">
                            <input type="hidden" name="branch_response_policy" value="any_member">
                        </div>
                        <div class="col-md-4" id="taskHierarchyWrap">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" value="1" id="taskHierarchyVisibility"
                                    name="hierarchy_visibility">
                                <label class="form-check-label" for="taskHierarchyVisibility">اعلان سلسله‌مراتبی برای مدیران
                                    میانی</label>
                            </div>
                            <small class="text-muted" id="taskHierarchyHelp">مدیران مجاز در زنجیره نقش مخاطبان، فقط برای
                                مشاهده مطلع می‌شوند.</small>
                            <small class="text-danger d-none" id="taskHierarchyUnitHint">اعلان سلسله‌مراتبی فقط برای تسک‌های
                                واحد خودتان قابل استفاده است؛ برای واحدهای دیگر، مطلعین را دستی انتخاب کنید.</small>
                        </div>
                        <div class="col-12" id="taskObserversWrap">
                            <fieldset id="taskObserversFieldset" class="border-0 p-0 m-0">
                                <?php
                                $observerPickerId = 'taskObserverPicker';
                                $observerPickerExisting = [];
                                $observerPickerLock = false;
                                include BASE_PATH . '/app/views/tasks/_observer_picker.php';
                                ?>
                            </fieldset>
                        </div>

                        <div class="col-12">
                            <div class="alert alert-info py-2 mb-0">
                                در حالت «تمام افراد واجد شرایط»، انتخاب افراد به‌صورت خودکار انجام می‌شود.
                            </div>
                        </div>
                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary" id="taskSubmitButton">ثبت تسک</button>
                            <button type="button" class="btn btn-light" data-bs-toggle="collapse"
                                data-bs-target="#taskCreatePanel">انصراف</button>
                            <span class="align-self-center text-muted" id="taskFormMessage" role="status"></span>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <?php
    $renderTaskTable = static function (array $rows, bool $created, bool $observer = false) use ($taskKindLabels, $statusLabels): void {
    ?>
        <div class="taskListPanel">
            <div class="row g-2 p-3">
                <div class="col-md-4"><input type="search" class="form-control taskListSearch"
                        placeholder="جست‌وجوی عنوان، ثبت‌کننده، اولویت یا نوع تسک"></div>
                <div class="col-md-3"><select class="form-select taskListStatus">
                        <option value="">همه وضعیت‌ها</option>
                        <option value="active">در جریان</option>
                        <option value="awaiting_review">در انتظار بررسی</option>
                        <option value="closed">بسته‌شده</option>
                        <option value="cancelled">لغوشده</option>
                    </select></div>
                <div class="col-md-3"><select class="form-select taskListPriority">
                        <option value="">همه اولویت‌ها</option>
                        <option value="normal">عادی</option>
                        <option value="important">مهم</option>
                        <option value="urgent">فوری</option>
                    </select></div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>عنوان</th>
                            <th>نوع</th>
                            <th>ثبت‌کننده</th>
                            <th>اولویت</th>
                            <th>مهلت / زمان یادآوری</th>
                            <th><?= $created ? 'تعداد مخاطب' : ($observer ? 'نوع اطلاع' : 'وضعیت پاسخ شما') ?></th>
                            <th><?= $created ? 'تغییرات پاسخ' : 'وضعیت' ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$rows): ?><tr>
                                <td colspan="7" class="text-center text-muted py-4">موردی برای نمایش وجود ندارد.</td>
                            </tr>
                            <?php else: foreach ($rows as $task): ?>
                                <?php $taskSearch = mb_strtolower(($task['title'] ?? '') . ' ' . ($task['creator_name'] ?? '') . ' ' . ($taskKindLabels[$task['task_kind']] ?? $task['task_kind']) . ' ' . ($task['priority'] ?? ''), 'UTF-8'); ?>
                                <tr class="taskListRow" data-search="<?= task_h($taskSearch) ?>"
                                    data-status="<?= task_h($task['status']) ?>" data-priority="<?= task_h($task['priority']) ?>">
                                    <td><a
                                            href="<?= BASE_URL ?>tasks/detail?id=<?= (int)$task['id'] ?>"><?= task_h($task['title']) ?></a>
                                    </td>
                                    <td><?= task_h($taskKindLabels[$task['task_kind']] ?? $task['task_kind']) ?></td>
                                    <td><?= task_h($task['creator_name']) ?></td>
                                    <td><?= task_h(['normal' => 'عادی', 'important' => 'مهم', 'urgent' => 'فوری'][$task['priority']] ?? $task['priority']) ?>
                                    </td>
                                    <td><?= $task['due_at'] ? task_h(function_exists('jdate') ? jdate('Y/m/d H:i', strtotime($task['due_at'])) : $task['due_at']) : '—' ?>
                                    </td>
                                    <?php if ($created): ?>
                                        <td><?= number_format((int)$task['recipient_count']) ?></td>
                                        <td><a href="<?= BASE_URL ?>tasks/recipient-status?id=<?= (int)$task['id'] ?>"><?= number_format((int)$task['response_change_count']) ?>
                                                تغییر — جزئیات</a></td>
                                    <?php elseif ($observer): ?>
                                        <td><?= ($task['observer_type'] ?? '') === 'hierarchical' ? 'مطلع سلسله‌مراتبی' : ((($task['observer_type'] ?? '') === 'both') ? 'مطلع انتخابی و سلسله‌مراتبی' : 'مطلع انتخابی') ?>
                                        </td>
                                        <td><?= task_h($statusLabels[$task['status']] ?? $task['status']) ?></td>
                                    <?php else: ?>
                                        <td>مخاطب واقعی</td>
                                        <td><?= task_h($statusLabels[$task['status']] ?? $task['status']) ?></td>
                                    <?php endif; ?>
                                </tr>
                        <?php endforeach;
                        endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3">
                <small class="text-muted taskListPageInfo"></small>
                <div class="btn-group" dir="ltr">
                    <button type="button" class="btn btn-outline-secondary btn-sm taskListPrev">قبلی</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm taskListNext">بعدی</button>
                </div>
            </div>
        </div>
    <?php
    };
    ?>
    <section class="card shadow-sm mb-4">
        <div class="card-header bg-white"><strong>تسک‌هایی که خودم ثبت کرده‌ام</strong></div>
        <?php $renderTaskTable($createdTasks, true); ?>
    </section>
    <section class="card shadow-sm mb-4">
        <div class="card-header bg-white"><strong>تسک‌هایی که مخاطب آن‌ها هستم</strong></div>
        <?php $renderTaskTable($receivedTasks, false); ?>
    </section>
    <section class="card shadow-sm">
        <div class="card-header bg-white"><strong>تسک‌های جاری در مجموعه</strong></div>
        <?php $renderTaskTable($observerTasks, false, true); ?>
    </section>
</div>

<script>
    (() => {
        document.querySelectorAll('.taskListPanel').forEach(panel => {
            const rows = Array.from(panel.querySelectorAll('.taskListRow'));
            const search = panel.querySelector('.taskListSearch');
            const status = panel.querySelector('.taskListStatus');
            const priority = panel.querySelector('.taskListPriority');
            const info = panel.querySelector('.taskListPageInfo');
            const prev = panel.querySelector('.taskListPrev');
            const next = panel.querySelector('.taskListNext');
            let page = 1;
            const size = 10;

            function renderList() {
                const q = search.value.trim().toLocaleLowerCase('fa');
                const filtered = rows.filter(row =>
                    (!q || row.dataset.search.includes(q)) &&
                    (!status.value || row.dataset.status === status.value) &&
                    (!priority.value || row.dataset.priority === priority.value)
                );
                const pages = Math.max(1, Math.ceil(filtered.length / size));
                page = Math.min(page, pages);
                const start = (page - 1) * size;
                const visible = new Set(filtered.slice(start, start + size));
                rows.forEach(row => row.classList.toggle('d-none', !visible.has(row)));
                info.textContent = filtered.length ?
                    'نمایش ' + (start + 1) + ' تا ' + Math.min(start + size, filtered.length) + ' از ' +
                    filtered.length + ' مورد — صفحه ' + page + ' از ' + pages :
                    'موردی پیدا نشد';
                prev.disabled = page <= 1 || !filtered.length;
                next.disabled = page >= pages || !filtered.length;
            }
            search.addEventListener('input', () => {
                page = 1;
                renderList();
            });
            status.addEventListener('change', () => {
                page = 1;
                renderList();
            });
            priority.addEventListener('change', () => {
                page = 1;
                renderList();
            });
            prev.addEventListener('click', () => {
                page--;
                renderList();
            });
            next.addEventListener('click', () => {
                page++;
                renderList();
            });
            renderList();
        });
    })();
</script>

<?php if ($canCreate): ?>
    <script>
        (() => {
            const form = document.getElementById('taskCreateForm');
            const kind = document.getElementById('taskKind');
            const mode = document.getElementById('taskAudienceMode');
            const targetUnit = document.getElementById('taskTargetUnit');
            const searchInput = document.getElementById('taskAudienceSearch');
            const rolesWrap = document.getElementById('taskRolesWrap');
            const usersWrap = document.getElementById('taskUsersWrap');
            const branchesWrap = document.getElementById('taskBranchesWrap');
            const branchPolicyWrap = document.getElementById('taskBranchPolicyWrap');
            const reminderAllWrap = document.getElementById('reminderAllWrap');
            const reminderAllPeople = document.getElementById('reminderAllPeople');
            const modeWrap = document.getElementById('taskAudienceModeWrap');
            const roles = document.getElementById('taskRoles');
            const users = document.getElementById('taskUsers');
            const branches = document.getElementById('taskBranches');
            const hierarchyWrap = document.getElementById('taskHierarchyWrap');
            const hierarchyCheckbox = document.getElementById('taskHierarchyVisibility');
            const message = document.getElementById('taskFormMessage');
            const submit = document.getElementById('taskSubmitButton');
            const csrf = form.querySelector('[name="_csrf_token"]').value;

            async function post(operation, extra = {}) {
                const body = new FormData();
                body.append('_csrf_token', csrf);
                body.append('operation', operation);
                Object.entries(extra).forEach(([key, value]) => {
                    if (Array.isArray(value)) value.forEach(item => body.append(key + '[]', item));
                    else body.append(key, value);
                });
                const response = await fetch('/tasks/ajax-handler', {
                    method: 'POST',
                    body,
                    credentials: 'same-origin'
                });
                return response.json();
            }

            function selected(select) {
                return Array.from(select.selectedOptions).map(option => option.value);
            }

            let ownUnitId = '';
            async function loadUnits() {
                const data = await post('eligible_units');
                ownUnitId = String(data.own_unit_id || '');
                targetUnit.innerHTML = '';
                (data.units || []).forEach(item => {
                    targetUnit.add(new Option(item.name, item.id));
                });
            }

            function filterAudienceOptions() {
                const query = searchInput.value.trim().toLocaleLowerCase('fa');
                [users, roles, branches].forEach(select => {
                    Array.from(select.options).forEach(option => {
                        option.hidden = !!query && !option.text.toLocaleLowerCase('fa').includes(query);
                    });
                });
            }

            const branchRoles = document.getElementById('taskBranchRoles');
            const branchRolesWrap = document.getElementById('taskBranchRolesWrap');
            async function loadBranchRoles() {
                const previous = new Set(selected(branchRoles));
                branchRoles.innerHTML = '';
                const chosenBranches = selected(branches);
                if (!chosenBranches.length) return;
                const data = await post('eligible_branch_roles', {
                    unit_id: targetUnit.value,
                    branch_ids: chosenBranches
                });
                (data.roles || []).forEach(item => {
                    const option = new Option(item.role_name, item.id);
                    option.selected = previous.has(String(item.id));
                    branchRoles.add(option);
                });
            }

            async function loadAudience() {
                const taskKind = kind.value;
                const reminder = taskKind !== 'organizational';
                // در یادآوری‌ها «مهلت» همان زمان یادآوری است (اعلان و پاپ‌آپ در همان زمان نمایش داده می‌شود)
                document.getElementById('taskDueLabel').textContent = reminder ? 'زمان یادآوری' : 'مهلت انجام';
                document.getElementById('taskDueReminderHint').classList.toggle('d-none', !reminder);
                document.getElementById('taskDueAt').required = reminder;
                document.getElementById('taskTargetUnitWrap').classList.toggle('d-none', reminder);
                hierarchyWrap.classList.toggle('d-none', reminder);
                if (reminder) hierarchyCheckbox.checked = false;
                // Observers (مطلعین) exist only on organizational tasks; the hierarchy option only for the creator's own unit.
                document.getElementById('taskObserversWrap').classList.toggle('d-none', reminder);
                document.getElementById('taskObserversFieldset').disabled = reminder;
                const otherUnit = !reminder && ownUnitId !== '' && String(targetUnit.value) !== ownUnitId;
                hierarchyCheckbox.disabled = otherUnit;
                if (otherUnit) hierarchyCheckbox.checked = false;
                document.getElementById('taskHierarchyUnitHint').classList.toggle('d-none', !otherUnit);
                document.getElementById('taskHierarchyHelp').classList.toggle('d-none', otherUnit);
                document.getElementById('taskAudienceSearchWrap').classList.toggle('d-none', taskKind ===
                    'personal_reminder');
                const branchReminder = taskKind === 'branch_reminder';
                reminderAllWrap.classList.toggle('d-none', !branchReminder);
                if (!branchReminder) reminderAllPeople.checked = false;
                modeWrap.classList.toggle('d-none', reminder);
                branchPolicyWrap.classList.toggle('d-none', mode.value !== 'branches' || reminder);
                if (reminder) {
                    mode.value = 'reminders';
                } else if (mode.value === 'reminders') {
                    mode.value = 'individuals';
                }

                // "All eligible people" = every subordinate of the creator: only for information-only tasks in the creator's own unit.
                const allPeopleOption = mode.querySelector('option[value="all_people"]');
                const allPeopleAllowed = !reminder && delivery.value === 'notice' && !otherUnit;
                allPeopleOption.hidden = !allPeopleAllowed;
                allPeopleOption.disabled = !allPeopleAllowed;
                if (!allPeopleAllowed && mode.value === 'all_people') mode.value = 'individuals';

                const currentMode = mode.value;
                rolesWrap.classList.toggle('d-none', currentMode !== 'roles');
                // A personal reminder is always for the creator, so there is nobody to pick; it only needs the popup.
                usersWrap.classList.toggle('d-none', taskKind === 'personal_reminder' || currentMode === 'all_people' ||
                    currentMode === 'branches' || (branchReminder && reminderAllPeople.checked));
                const popupBox = document.getElementById('taskPopupEnabled');
                if (taskKind === 'personal_reminder') popupBox.checked = true;
                popupBox.disabled = taskKind === 'personal_reminder';
                // یادآوری شخصی همیشه پاپ‌آپ دارد.
                document.getElementById('taskPopupWrap').classList.toggle('d-none', taskKind === 'personal_reminder');
                document.getElementById('taskPopupLabel').textContent = reminder ? 'اعلان پاپ‌آپ در زمان یادآوری' :
                    'اعلان پاپ‌آپ هنگام ورود مخاطب';
                // نوع ابلاغ: در یادآوری فقط «صرفاً اطلاع‌رسانی» قابل انتخاب است.
                Array.from(delivery.options).forEach(option => {
                    const blocked = reminder && option.value !== 'notice';
                    option.disabled = blocked;
                    option.hidden = blocked;
                });
                if (reminder) {
                    if (delivery.value !== 'notice') delivery.dataset.previous = delivery.value;
                    delivery.value = 'notice';
                } else if (delivery.dataset.previous) {
                    delivery.value = delivery.dataset.previous;
                    delete delivery.dataset.previous;
                }
                branchesWrap.classList.toggle('d-none', currentMode !== 'branches');
                branchPolicyWrap.classList.toggle('d-none', currentMode !== 'branches');
                branchRolesWrap.classList.toggle('d-none', currentMode !== 'branches');
                branchRoles.innerHTML = '';

                users.innerHTML = '';
                roles.innerHTML = '';
                branches.innerHTML = '';

                if (currentMode === 'branches') {
                    const data = await post('eligible_branches', {
                        unit_id: targetUnit.value
                    });
                    (data.branches || []).forEach(item => {
                        const option = new Option(item.branch_name + (item.region_name ? ' (' + item
                            .region_name + ')' : ''), item.id);
                        branches.add(option);
                    });
                    filterAudienceOptions();
                    return;
                }

                if (currentMode === 'roles') {
                    const data = await post('eligible_roles', {
                        task_kind: taskKind,
                        unit_id: targetUnit.value
                    });
                    (data.roles || []).forEach(item => roles.add(new Option(item.role_name, item.id)));
                }

                const data = await post('eligible_users', {
                    task_kind: taskKind,
                    unit_id: targetUnit.value
                });
                (data.users || []).forEach(item => {
                    const option = new Option(
                        item.full_name + ' — ' + item.role_name + ' — ' + item.branch_name,
                        item.id
                    );
                    users.add(option);
                });
                filterAudienceOptions();
            }

            const delivery = document.getElementById('taskDelivery');
            delivery.addEventListener('change', loadAudience);
            kind.addEventListener('change', loadAudience);
            targetUnit.addEventListener('change', loadAudience);
            searchInput.addEventListener('input', filterAudienceOptions);
            mode.addEventListener('change', loadAudience);
            reminderAllPeople.addEventListener('change', loadAudience);
            branches.addEventListener('change', () => {
                loadBranchRoles().catch(error => {
                    message.textContent = error.message;
                });
            });
            roles.addEventListener('change', async () => {
                if (mode.value !== 'roles') return;
                users.innerHTML = '';
                const data = await post('eligible_users', {
                    task_kind: kind.value,
                    unit_id: targetUnit.value,
                    role_ids: selected(roles)
                });
                (data.users || []).forEach(item => users.add(new Option(
                    item.full_name + ' — ' + item.role_name + ' — ' + item.branch_name,
                    item.id
                )));
                filterAudienceOptions();
            });

            form.addEventListener('submit', async event => {
                event.preventDefault();
                message.textContent = '';
                if (kind.value !== 'organizational' && !document.getElementById('taskDueAtGregorian').value) {
                    message.textContent = 'زمان یادآوری را انتخاب کنید.';
                    return;
                }
                submit.disabled = true;
                const body = new FormData(form);
                body.append('operation', 'create_task');
                body.set('audience[mode]', kind.value === 'branch_reminder' && reminderAllPeople.checked ?
                    'all_people' : mode.value);
                if (mode.value === 'all_people' || mode.value === 'roles' || (kind.value ===
                        'branch_reminder' && reminderAllPeople.checked)) {
                    body.delete('audience[user_ids][]');
                }
                if (mode.value !== 'roles') body.delete('audience[role_ids][]');
                if (mode.value !== 'branches') body.delete('audience[branch_ids][]');
                if (mode.value !== 'branches') body.delete('audience[branch_role_ids][]');

                try {
                    const response = await fetch('/tasks/ajax-handler', {
                        method: 'POST',
                        body,
                        credentials: 'same-origin'
                    });
                    const result = await response.json();
                    if (!result.success) throw new Error(result.message || 'ثبت تسک انجام نشد.');
                    message.textContent = result.message;
                    window.location.reload();
                } catch (error) {
                    message.textContent = error.message;
                    submit.disabled = false;
                }
            });

            loadUnits().then(async () => {
                await loadAudience();
            }).catch(error => {
                message.textContent = error.message;
            });
        })();
    </script>
<?php endif; ?>

<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>