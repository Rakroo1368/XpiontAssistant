<?php
require_once BASE_PATH . '/app/views/includes/header.php';

function task_unit_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="mb-1">مجوزهای ارجاع بین واحدی تسک</h2>
            <div class="text-muted">هر مجوز فقط مسیر مبدأ به مقصد را فعال می‌کند؛ جهت معکوس به‌صورت خودکار مجاز نمی‌شود.</div>
        </div>
        <a href="<?= BASE_URL ?>tasks" class="btn btn-outline-secondary">بازگشت به تسک‌ها</a>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white"><strong>ثبت مجوز جدید</strong></div>
        <div class="card-body">
            <form id="unitGrantForm" class="row g-3">
                <input type="hidden" name="_csrf_token" value="<?= task_unit_h($csrf) ?>">
                <div class="col-md-5">
                    <label class="form-label" for="sourceUnit">واحد مبدأ</label>
                    <select class="form-select" id="sourceUnit" name="source_unit_id" required>
                        <option value="">انتخاب کنید</option>
                        <?php foreach ($units as $unit): ?>
                            <option value="<?= (int)$unit['id'] ?>"><?= task_unit_h($unit['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="targetUnit">واحد مقصد</label>
                    <select class="form-select" id="targetUnit" name="target_unit_id" required>
                        <option value="">انتخاب کنید</option>
                        <?php foreach ($units as $unit): ?>
                            <option value="<?= (int)$unit['id'] ?>"><?= task_unit_h($unit['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 align-self-end">
                    <button class="btn btn-primary w-100" type="submit">ثبت مجوز</button>
                </div>
                <div class="col-12"><span id="unitGrantMessage" class="text-muted" role="status"></span></div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white"><strong>فهرست مجوزها</strong></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>مبدأ</th><th>مقصد</th><th>ثبت‌کننده مجوز</th><th>وضعیت</th><th>عملیات</th></tr></thead>
                <tbody>
                <?php if (!$grants): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">مجوزی ثبت نشده است.</td></tr>
                <?php else: ?>
                    <?php foreach ($grants as $grant): ?>
                    <tr>
                        <td><?= task_unit_h($grant['source_unit_name']) ?></td>
                        <td><?= task_unit_h($grant['target_unit_name']) ?></td>
                        <td><?= task_unit_h($grant['grantor_name']) ?></td>
                        <td><?= (int)$grant['is_active'] === 1 ? 'فعال' : 'غیرفعال' ?></td>
                        <td>
                            <?php if ((int)$grant['is_active'] === 1): ?>
                                <button class="btn btn-sm btn-outline-danger revokeUnitGrant" type="button" data-id="<?= (int)$grant['id'] ?>">غیرفعال‌سازی</button>
                            <?php else: ?>
                                <span class="text-muted">برای فعال‌سازی دوباره، همان مبدأ و مقصد را ثبت کنید.</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(() => {
    const csrf = <?= json_encode($csrf) ?>;
    const message = document.getElementById('unitGrantMessage');

    async function send(body) {
        const response = await fetch('/tasks/unit-permissions/ajax-handler', {method: 'POST', body, credentials: 'same-origin'});
        const result = await response.json();
        if (!result.success) throw new Error(result.message || 'عملیات انجام نشد.');
        return result;
    }

    const form = document.getElementById('unitGrantForm');
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        const body = new FormData(form);
        body.append('operation', 'grant');
        try {
            const result = await send(body);
            message.textContent = result.message;
            window.location.reload();
        } catch (error) {
            message.textContent = error.message;
            button.disabled = false;
        }
    });

    document.querySelectorAll('.revokeUnitGrant').forEach(button => {
        button.addEventListener('click', async () => {
            if (!window.confirm('این مسیر ارجاع غیرفعال شود؟')) return;
            button.disabled = true;
            const body = new FormData();
            body.append('_csrf_token', csrf);
            body.append('operation', 'revoke');
            body.append('permission_id', button.dataset.id);
            try {
                await send(body);
                window.location.reload();
            } catch (error) {
                message.textContent = error.message;
                button.disabled = false;
            }
        });
    });
})();
</script>

<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
