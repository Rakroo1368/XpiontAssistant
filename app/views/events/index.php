<?php
require_once BASE_PATH . '/app/views/includes/header.php';

function event_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<style>
    jdp-container {
        z-index: 1060 !important;
    }
</style>
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="mb-1">ایونت‌های کاری</h2>
            <div class="text-muted">ثبت نتیجه فعالیت‌ها و مستندسازی کارهای مرتبط با تسک‌ها</div>
        </div>
        <?php if ($canCreate): ?>
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#eventCreateModal">ثبت ایونت جدید</button>
        <?php endif; ?>
    </div>

    <?php if ($canCreate): ?>
    <div class="modal fade" id="eventCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">ثبت ایونت جدید</h5>
                    <button type="button" class="btn-close ms-0" data-bs-dismiss="modal" aria-label="بستن"></button>
                </div>
                <div class="modal-body">
            <form id="eventCreateForm">
                <input type="hidden" name="_csrf_token" value="<?= event_h($csrf) ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="eventTitle">عنوان</label>
                        <input class="form-control" id="eventTitle" name="title" maxlength="200" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="eventType">نوع فعالیت</label>
                        <input class="form-control" id="eventType" name="event_type" maxlength="80" placeholder="جلسه، بازدید، پیگیری...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="eventDate">تاریخ و ساعت وقوع</label>
                        <input class="form-control" type="text" id="eventDatePicker" data-jdp data-jdp-target-value-input="#eventDateGregorian" data-jdp-target-value-type="gregorian" placeholder="تاریخ و ساعت شمسی" required>
                        <input type="hidden" id="eventDateGregorian" name="occurred_at">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="eventRegion">منطقه</label>
                        <select class="form-select" id="eventRegion" name="region_id">
                            <option value="">انتخاب نشده</option>
                            <?php foreach ($locations['regions'] as $region): ?>
                                <option value="<?= (int)$region['id'] ?>"><?= event_h($region['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="eventBranch">شعبه</label>
                        <select class="form-select" id="eventBranch" name="branch_id">
                            <option value="">انتخاب نشده</option>
                            <?php foreach ($locations['branches'] as $branch): ?>
                                <option value="<?= (int)$branch['id'] ?>"><?= event_h($branch['branch_name']) ?><?= $branch['region_name'] ? ' (' . event_h($branch['region_name']) . ')' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="eventContract">قرارداد مرتبط (اختیاری)</label>
                        <select class="form-select" id="eventContract" name="contract_id">
                            <option value="">بدون اتصال به قرارداد</option>
                            <?php foreach ($contracts as $contract): ?>
                                <option value="<?= (int)$contract['id'] ?>">
                                    <?= event_h($contract['organization_name']) ?>
                                    (<?= $contract['contract_type'] === 'national' ? 'سراسری' : event_h($contract['region_name'] ?? '') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="eventLocation">محل دقیق / توضیح مکان</label>
                        <input class="form-control" id="eventLocation" name="location_text" maxlength="255">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="eventDescription">شرح و نتیجه فعالیت</label>
                        <textarea class="form-control" id="eventDescription" name="description" rows="4"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="eventParticipants">افراد مرتبط</label>
                        <select class="form-select" id="eventParticipants" name="participant_user_ids[]" multiple size="7">
                            <?php foreach ($participants as $person): ?>
                                <option value="<?= (int)$person['id'] ?>"><?= event_h($person['full_name']) ?> — <?= event_h($person['role_name']) ?> — <?= event_h($person['branch_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">فقط افراد داخل محدوده جغرافیایی مجاز شما نمایش داده می‌شوند.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="eventTasks">تسک‌های مرتبط (اختیاری)</label>
                        <select class="form-select" id="eventTasks" name="task_ids[]" multiple size="7">
                            <?php foreach ($eligibleTasks as $linkedTask): ?>
                                <option value="<?= (int)$linkedTask['id'] ?>">#<?= (int)$linkedTask['id'] ?> — <?= event_h($linkedTask['title']) ?> (<?= event_h($linkedTask['status']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">ایونت می‌تواند مستقل باشد یا به چند تسک مرتبط شود.</small>
                    </div>
                    <div class="col-12 d-flex gap-2 align-items-center">
                        <button class="btn btn-primary" type="submit">ثبت ایونت</button>
                        <span id="eventCreateMessage" class="text-muted" role="status"></span>
                    </div>
                </div>
            </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <section class="card shadow-sm">
        <div class="card-header bg-white"><strong>فهرست ایونت‌های قابل مشاهده</strong></div>
        <div class="row g-2 p-3">
            <div class="col-md-6"><input class="form-control" type="search" id="eventListSearch" placeholder="جست‌وجوی عنوان، نوع فعالیت، محل یا ثبت‌کننده"></div>
            <div class="col-md-3"><select class="form-select" id="eventListTypeFilter"><option value="">همه انواع ایونت</option></select></div>
            <div class="col-md-3"><select class="form-select" id="eventListUnitFilter"><option value="">همه واحدها</option></select></div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>عنوان</th><th>نوع</th><th>تاریخ وقوع</th><th>قرارداد مرتبط</th><th>محل</th><th>ثبت‌کننده</th></tr></thead>
                <tbody>
                <?php if (!$events): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">ایونتی برای نمایش وجود ندارد.</td></tr>
                <?php else: ?>
                    <?php foreach ($events as $event): ?>
                    <?php $eventSearch = mb_strtolower(($event['title'] ?? '') . ' ' . ($event['event_type'] ?? '') . ' ' . ($event['branch_name'] ?? '') . ' ' . ($event['region_name'] ?? '') . ' ' . ($event['location_text'] ?? '') . ' ' . ($event['creator_name'] ?? '') . ' ' . ($event['contract_name'] ?? ''), 'UTF-8'); ?>
                    <tr class="eventListRow" data-search="<?= event_h($eventSearch) ?>" data-type="<?= event_h($event['event_type']) ?>" data-unit="<?= event_h($event['unit_name'] ?? '') ?>">
                        <td><a href="<?= BASE_URL ?>events/detail?id=<?= (int)$event['id'] ?>"><?= event_h($event['title']) ?></a></td>
                        <td><?= event_h($event['event_type'] ?: '—') ?></td>
                        <td><?= event_h(function_exists('jdate') ? jdate('Y/m/d H:i', strtotime($event['occurred_at'])) : $event['occurred_at']) ?></td>
                        <td><?= event_h($event['contract_name'] ?: '—') ?></td>
                        <td><?= event_h($event['branch_name'] ?: ($event['region_name'] ?: ($event['location_text'] ?: '—'))) ?></td>
                        <td><?= event_h($event['creator_name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3">
            <small class="text-muted" id="eventListPageInfo"></small>
            <div class="btn-group" dir="ltr">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="eventListPrev">قبلی</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="eventListNext">بعدی</button>
            </div>
        </div>
    </section>
</div>

<script>
(() => {
    const rows = Array.from(document.querySelectorAll('.eventListRow'));
    const search = document.getElementById('eventListSearch');
    const info = document.getElementById('eventListPageInfo');
    const typeFilter = document.getElementById('eventListTypeFilter');
    const unitFilter = document.getElementById('eventListUnitFilter');
    const prev = document.getElementById('eventListPrev');
    const next = document.getElementById('eventListNext');
    const size = 10;
    let page = 1;
    function populateFilter(select, key) {
        const values = Array.from(new Set(rows.map(row => row.dataset[key]).filter(Boolean))).sort((a, b) => a.localeCompare(b, 'fa'));
        values.forEach(value => select.add(new Option(value, value)));
    }
    populateFilter(typeFilter, 'type');
    populateFilter(unitFilter, 'unit');
    function render() {
        const q = search.value.trim().toLocaleLowerCase('fa');
        const filtered = rows.filter(row =>
            (!q || row.dataset.search.includes(q)) &&
            (!typeFilter.value || row.dataset.type === typeFilter.value) &&
            (!unitFilter.value || row.dataset.unit === unitFilter.value)
        );
        const pages = Math.max(1, Math.ceil(filtered.length / size));
        page = Math.min(page, pages);
        const start = (page - 1) * size;
        const visible = new Set(filtered.slice(start, start + size));
        rows.forEach(row => row.classList.toggle('d-none', !visible.has(row)));
        info.textContent = filtered.length ? 'نمایش ' + (start + 1) + ' تا ' + Math.min(start + size, filtered.length) + ' از ' + filtered.length + ' ایونت — صفحه ' + page + ' از ' + pages : 'ایونتی پیدا نشد';
        prev.disabled = page <= 1 || !filtered.length;
        next.disabled = page >= pages || !filtered.length;
    }
    search.addEventListener('input', () => { page = 1; render(); });
    typeFilter.addEventListener('change', () => { page = 1; render(); });
    unitFilter.addEventListener('change', () => { page = 1; render(); });
    prev.addEventListener('click', () => { page--; render(); });
    next.addEventListener('click', () => { page++; render(); });
    render();
})();
</script>

<?php if ($canCreate): ?>
<script>
(() => {
    const form = document.getElementById('eventCreateForm');
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const message = document.getElementById('eventCreateMessage');
        button.disabled = true;
        const body = new FormData(form);
        body.append('operation', 'create_event');
        try {
            const response = await fetch('/events/ajax-handler', {method: 'POST', body, credentials: 'same-origin'});
            const result = await response.json();
            if (!result.success) throw new Error(result.message || 'ثبت ایونت انجام نشد.');
            message.textContent = result.message;
            window.location.href = '/events/detail?id=' + encodeURIComponent(result.event_id);
        } catch (error) {
            message.textContent = error.message;
            button.disabled = false;
        }
    });
})();
</script>
<?php endif; ?>

<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
