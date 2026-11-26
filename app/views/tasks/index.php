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
                            <option value="organizational">تسک سازمانی</option>
                            <option value="personal_reminder">یادآوری شخصی</option>
                            <option value="branch_reminder">یادآوری هم‌شعبه‌ای</option>
                        </select>
                    </div>
                    <div class="col-md-3">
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
                        <label class="form-label" for="taskDueAt">مهلت انجام</label>
                        <input class="form-control" type="datetime-local" id="taskDueAt" name="due_at">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="taskTitle">عنوان</label>
                        <input class="form-control" type="text" id="taskTitle" name="title" maxlength="200" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="taskDescription">شرح</label>
                        <textarea class="form-control" id="taskDescription" name="description" rows="3"></textarea>
                    </div>
                    <div class="col-md-4" id="taskAudienceModeWrap">
                        <label class="form-label" for="taskAudienceMode">روش تعیین مخاطب</label>
                        <select class="form-select" id="taskAudienceMode" name="audience[mode]">
                            <option value="individuals">انتخاب افراد</option>
                            <option value="roles">بر اساس سمت</option>
                            <option value="all_people">تمام افراد واجد شرایط</option>
                            <option value="branches">انتخاب شعبه‌ها</option>
                            <option value="reminders">هم‌شعبه‌ای‌ها</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-none" id="taskRolesWrap">
                        <label class="form-label" for="taskRoles">سمت‌ها</label>
                        <select class="form-select" id="taskRoles" name="audience[role_ids][]" multiple size="5"></select>
                        <small class="text-muted">در حالت سمت، خالی گذاشتن افراد یعنی همه افراد واجد شرایط آن سمت‌ها.</small>
                    </div>
                    <div class="col-md-4" id="taskUsersWrap">
                        <label class="form-label" for="taskUsers">افراد</label>
                        <select class="form-select" id="taskUsers" name="audience[user_ids][]" multiple size="6"></select>
                        <small class="text-muted">برای انتخاب چند نفر از کلید Ctrl استفاده کنید.</small>
                    </div>
                    <div class="col-md-4 d-none" id="taskBranchesWrap">
                        <label class="form-label" for="taskBranches">شعبه‌ها</label>
                        <select class="form-select" id="taskBranches" name="audience[branch_ids][]" multiple size="6"></select>
                    </div>
                    <div class="col-md-4 d-none" id="reminderAllWrap">
                        <div class="form-check mt-4">
                            <input class="form-check-input" type="checkbox" value="1" id="reminderAllPeople">
                            <label class="form-check-label" for="reminderAllPeople">ارسال یادآوری به همه هم‌شعبه‌ای‌های واجد شرایط</label>
                        </div>
                    </div>
                    <div class="col-md-4 d-none" id="taskBranchPolicyWrap">
                        <label class="form-label" for="taskBranchPolicy">چه کسی از طرف شعبه پاسخ دهد؟</label>
                        <select class="form-select" id="taskBranchPolicy" name="branch_response_policy">
                            <option value="any_member">هر یک از کارکنان شعبه</option>
                            <option value="manager_only">مدیر یا جانشین مجاز</option>
                        </select>
                    </div>
                    <div class="col-md-4" id="taskHierarchyWrap">
                        <div class="form-check mt-4">
                            <input class="form-check-input" type="checkbox" value="1" id="taskHierarchy" name="hierarchy_visibility">
                            <label class="form-check-label" for="taskHierarchy">نمایش فقط‌خواندنی برای مدیران بالادست</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="alert alert-info py-2 mb-0">
                            در حالت «تمام افراد واجد شرایط»، انتخاب افراد به‌صورت خودکار انجام می‌شود.
                        </div>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" id="taskSubmitButton">ثبت تسک</button>
                        <button type="button" class="btn btn-light" data-bs-toggle="collapse" data-bs-target="#taskCreatePanel">انصراف</button>
                        <span class="align-self-center text-muted" id="taskFormMessage" role="status"></span>
                    </div>
                </div>
            </form>
        </div>
    </section>
    <?php endif; ?>

    <section class="card shadow-sm">
        <div class="card-header bg-white"><strong>فهرست تسک‌های قابل مشاهده</strong></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>عنوان</th>
                        <th>نوع</th>
                        <th>ثبت‌کننده</th>
                        <th>اولویت</th>
                        <th>مهلت</th>
                        <th>مخاطب</th>
                        <th>وضعیت</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$tasks): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">تسکی برای نمایش وجود ندارد.</td></tr>
                <?php else: ?>
                    <?php foreach ($tasks as $task): ?>
                    <tr>
                        <td><a href="<?= BASE_URL ?>tasks/detail?id=<?= (int)$task['id'] ?>"><?= task_h($task['title']) ?></a></td>
                        <td><?= task_h($taskKindLabels[$task['task_kind']] ?? $task['task_kind']) ?></td>
                        <td><?= task_h($task['creator_name']) ?></td>
                        <td><?= task_h(['normal'=>'عادی','important'=>'مهم','urgent'=>'فوری'][$task['priority']] ?? $task['priority']) ?></td>
                        <td><?= $task['due_at'] ? task_h($task['due_at']) : '—' ?></td>
                        <td><?= $task['recipient_count'] === null ? '—' : number_format((int)$task['recipient_count']) ?></td>
                        <td><?= task_h($statusLabels[$task['status']] ?? $task['status']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php if ($canCreate): ?>
<script>
(() => {
    const form = document.getElementById('taskCreateForm');
    const kind = document.getElementById('taskKind');
    const mode = document.getElementById('taskAudienceMode');
    const rolesWrap = document.getElementById('taskRolesWrap');
    const usersWrap = document.getElementById('taskUsersWrap');
    const branchesWrap = document.getElementById('taskBranchesWrap');
    const branchPolicyWrap = document.getElementById('taskBranchPolicyWrap');
    const reminderAllWrap = document.getElementById('reminderAllWrap');
    const reminderAllPeople = document.getElementById('reminderAllPeople');
    const hierarchyWrap = document.getElementById('taskHierarchyWrap');
    const modeWrap = document.getElementById('taskAudienceModeWrap');
    const roles = document.getElementById('taskRoles');
    const users = document.getElementById('taskUsers');
    const branches = document.getElementById('taskBranches');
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
        const response = await fetch('/tasks/ajax-handler', {method: 'POST', body, credentials: 'same-origin'});
        return response.json();
    }

    function selected(select) {
        return Array.from(select.selectedOptions).map(option => option.value);
    }

    async function loadAudience() {
        const taskKind = kind.value;
        const reminder = taskKind !== 'organizational';
        const branchReminder = taskKind === 'branch_reminder';
        reminderAllWrap.classList.toggle('d-none', !branchReminder);
        if (!branchReminder) reminderAllPeople.checked = false;
        modeWrap.classList.toggle('d-none', reminder);
        hierarchyWrap.classList.toggle('d-none', reminder);
        branchPolicyWrap.classList.toggle('d-none', mode.value !== 'branches' || reminder);
        if (reminder) {
            mode.value = 'reminders';
        } else if (mode.value === 'reminders') {
            mode.value = 'individuals';
        }

        const currentMode = mode.value;
        rolesWrap.classList.toggle('d-none', currentMode !== 'roles');
        usersWrap.classList.toggle('d-none', currentMode === 'all_people' || currentMode === 'branches' || (branchReminder && reminderAllPeople.checked));
        branchesWrap.classList.toggle('d-none', currentMode !== 'branches');
        branchPolicyWrap.classList.toggle('d-none', currentMode !== 'branches');

        users.innerHTML = '';
        roles.innerHTML = '';
        branches.innerHTML = '';

        if (currentMode === 'branches') {
            const data = await post('eligible_branches');
            (data.branches || []).forEach(item => {
                const option = new Option(item.branch_name + (item.region_name ? ' (' + item.region_name + ')' : ''), item.id);
                branches.add(option);
            });
            return;
        }

        if (currentMode === 'roles') {
            const data = await post('eligible_roles', {task_kind: taskKind});
            (data.roles || []).forEach(item => roles.add(new Option(item.role_name, item.id)));
        }

        const data = await post('eligible_users', {task_kind: taskKind});
        (data.users || []).forEach(item => {
            const option = new Option(
                item.full_name + ' — ' + item.role_name + ' — ' + item.branch_name,
                item.id
            );
            users.add(option);
        });
    }

    kind.addEventListener('change', loadAudience);
    mode.addEventListener('change', loadAudience);
    reminderAllPeople.addEventListener('change', loadAudience);
    roles.addEventListener('change', async () => {
        if (mode.value !== 'roles') return;
        users.innerHTML = '';
        const data = await post('eligible_users', {task_kind: kind.value, role_ids: selected(roles)});
        (data.users || []).forEach(item => users.add(new Option(
            item.full_name + ' — ' + item.role_name + ' — ' + item.branch_name,
            item.id
        )));
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        message.textContent = '';
        submit.disabled = true;
        const body = new FormData(form);
        body.append('operation', 'create_task');
        body.set('audience[mode]', kind.value === 'branch_reminder' && reminderAllPeople.checked ? 'all_people' : mode.value);
        if (mode.value === 'all_people' || mode.value === 'roles' || (kind.value === 'branch_reminder' && reminderAllPeople.checked)) {
            body.delete('audience[user_ids][]');
        }
        if (mode.value !== 'roles') body.delete('audience[role_ids][]');
        if (mode.value !== 'branches') body.delete('audience[branch_ids][]');
        if (mode.value === 'reminders') body.set('audience[mode]', 'reminders');

        try {
            const response = await fetch('/tasks/ajax-handler', {method: 'POST', body, credentials: 'same-origin'});
            const result = await response.json();
            if (!result.success) throw new Error(result.message || 'ثبت تسک انجام نشد.');
            message.textContent = result.message;
            window.location.reload();
        } catch (error) {
            message.textContent = error.message;
            submit.disabled = false;
        }
    });

    loadAudience().catch(error => { message.textContent = error.message; });
})();
</script>
<?php endif; ?>

<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
