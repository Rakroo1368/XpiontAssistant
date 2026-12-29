<?php
require_once BASE_PATH . '/app/views/includes/header.php';
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$token = '<input type="hidden" name="_csrf_token" value="' . $e(csrf_token()) . '">';
?>
<div class="container-fluid py-3">
    <?php if ($canSend): ?>
    <div class="card mb-3"><div class="card-body">
        <h5>ارسال پیامک به علاقه‌مندان</h5>
        <form method="post" onsubmit="return confirm('پیامک برای همه علاقه‌مندان این دسته در صف ارسال قرار گیرد؟')">
            <?= $token ?><input type="hidden" name="action" value="send">
            <div class="row g-2">
                <div class="col-md-4"><label>دسته</label><select class="form-select" name="target" required>
                    <option value="">انتخاب کنید</option>
                    <?php foreach ([['topic', 'دسته کلی', $topics, $topicCounts], ['category', 'دسته کالا', $categories, $categoryCounts]] as [$type, $label, $list, $counts]): ?>
                        <optgroup label="<?= $label ?>">
                            <?php foreach ($list as $item): if (empty($counts[$item['id']])) continue; ?>
                                <option value="<?= $type ?>:<?= (int) $item['id'] ?>"><?= $e($item['title']) ?> (<?= (int) $counts[$item['id']] ?>)</option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select></div>
                <div class="col-md-4"><label>الگو</label><select class="form-select" name="template_id" required
                        onchange="document.getElementById('templatePreview').textContent = this.selectedOptions[0].dataset.text || ''">
                    <option value="">انتخاب کنید</option>
                    <?php foreach ($templates as $t): ?><option value="<?= (int) $t['id'] ?>" data-text="<?= $e($t['template_text']) ?>"><?= $e($t['template_name']) ?></option><?php endforeach; ?>
                </select></div>
                <div class="col-md-3"><label>حساب پیامک</label><select class="form-select" name="sms_account_id" required>
                    <?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>"><?= $e($a['account_name']) ?></option><?php endforeach; ?>
                </select></div>
                <div class="col-md-1 d-flex align-items-end"><button class="btn btn-success w-100">ارسال</button></div>
            </div>
        </form>
        <div id="templatePreview" class="text-muted small mt-2" style="white-space:pre-wrap"></div>
        <?php if (!$templates): ?><div class="alert alert-warning mt-2">ابتدا در صفحه الگوهای پیامک، الگویی در دسته «علاقه‌مندی‌ها» بسازید.</div><?php endif; ?>
    </div></div>

    <div class="card mb-3"><div class="card-body table-responsive">
        <h5>ارسال‌ها</h5>
        <table class="table">
            <thead><tr><th>تاریخ</th><th>دسته</th><th>الگو</th><th>کل</th><th>در صف</th><th>ارسال شد</th><th>ناموفق</th><th>رد شده</th></tr></thead>
            <tbody>
            <?php foreach ($queue as $q): ?>
                <tr><td dir="ltr"><?= $e(format_jalali_datetime($q['created_at'])) ?></td><td><?= $e($q['target']) ?></td><td><?= $e($q['template_name']) ?></td>
                    <td><?= (int) $q['total'] ?></td><td><?= (int) $q['pending'] ?></td><td><?= (int) $q['sent'] ?></td><td><?= (int) $q['failed'] ?></td><td><?= (int) $q['skipped'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (array_sum(array_column($queue, 'pending')) > 0): ?>
            <form method="post"><?= $token ?><input type="hidden" name="action" value="process">
                <button class="btn btn-outline-primary">ارسال ۵۰ مورد بعدی از صف</button>
            </form>
        <?php endif; ?>
    </div></div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-6"><div class="card"><div class="card-body">
            <h5>دسته‌های کلی</h5>
            <?php if ($canManage): ?>
            <form method="post" class="d-flex gap-2 mb-2">
                <?= $token ?><input type="hidden" name="action" value="add">
                <input class="form-control" name="title" maxlength="120" placeholder="عنوان دسته کلی جدید" required>
                <button class="btn btn-primary">افزودن</button>
            </form>
            <?php endif; ?>
            <table class="table">
                <thead><tr><th>عنوان</th><th>علاقه‌مندان</th><th>وضعیت</th></tr></thead>
                <tbody>
                <?php foreach ($topics as $t): ?>
                    <tr><td><?= $e($t['title']) ?></td><td><?= (int) ($topicCounts[$t['id']] ?? 0) ?></td>
                        <td><?php if ($canManage): ?><form method="post"><?= $token ?><input type="hidden" name="action" value="toggle">
                            <button class="btn btn-sm <?= $t['is_active'] ? 'btn-success' : 'btn-secondary' ?>" name="id" value="<?= (int) $t['id'] ?>"><?= $t['is_active'] ? 'فعال' : 'غیرفعال' ?></button>
                        </form><?php else: ?><?= $t['is_active'] ? 'فعال' : 'غیرفعال' ?><?php endif; ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div></div></div>
        <div class="col-lg-6"><div class="card"><div class="card-body" style="max-height:600px;overflow:auto">
            <h5>دسته‌های کالا</h5>
            <table class="table">
                <thead><tr><th>عنوان</th><th>علاقه‌مندان</th></tr></thead>
                <tbody>
                <?php foreach ($categories as $c): ?>
                    <tr><td><?= $e($c['title']) ?></td><td><?= (int) ($categoryCounts[$c['id']] ?? 0) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div></div></div>
    </div>
</div>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
