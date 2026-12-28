<?php
require_once BASE_PATH . '/app/views/includes/header.php';
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$table = static function (string $title, array $columns, array $rows) use ($e) { ?>
    <div class="card mb-3"><div class="card-body table-responsive">
        <h5><?= $e($title) ?></h5>
        <table class="table">
            <thead><tr><?php foreach ($columns as $label): ?><th><?= $e($label) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr><?php foreach (array_keys($columns) as $key): ?><td><?= $e($row[$key]) ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="<?= count($columns) ?>" class="text-center">موردی نیست.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div></div>
<?php };
?>
<div class="container-fluid py-3">
    <div class="row g-3 mb-3">
        <?php foreach (['contacts' => 'کل مخاطبین', 'members' => 'اعضای باشگاه', 'joined_30' => 'عضویت ۳۰ روز اخیر', 'opted_out' => 'عدم تمایل', 'invalid' => 'شماره نامعتبر'] as $key => $label): ?>
            <div class="col"><div class="card"><div class="card-body text-center">
                <div class="text-muted"><?= $label ?></div>
                <h4><?= number_format((int) $summary[$key]) ?></h4>
            </div></div></div>
        <?php endforeach; ?>
    </div>
    <?php
    $table('به تفکیک استان', ['title' => 'استان', 'contacts' => 'مخاطب', 'members' => 'عضو'], $byRegion);
    $table('اعضا به تفکیک سازمان (۲۰ مورد اول)', ['title' => 'سازمان', 'members' => 'عضو'], $byContract);
    $table('نتیجه سناریوها', ['title' => 'سناریو', 'total' => 'کل', 'active' => 'فعال', 'joined' => 'عضو شد', 'not_interested' => 'عدم تمایل', 'wrong_number' => 'شماره اشتباه'], $scenarios);
    if ($syncIssues) {
        $table('خطاهای همگام‌سازی (آخرین ۲۰ مورد)', ['source' => 'منبع', 'source_id' => 'شناسه', 'message' => 'پیام', 'created_at' => 'زمان'], $syncIssues);
    }
    ?>
</div>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
