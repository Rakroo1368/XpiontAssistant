<?php
require_once BASE_PATH . '/app/views/includes/header.php';
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$token = '<input type="hidden" name="_csrf_token" value="' . $e(csrf_token()) . '">';
?>
<div class="container-fluid py-3">
    <div class="card"><div class="card-body">
        <form method="post" class="d-flex gap-2 mb-3">
            <?= $token ?>
            <input class="form-control" name="title" maxlength="120" placeholder="عنوان دسته کلی جدید" required>
            <button class="btn btn-primary">افزودن</button>
        </form>
        <table class="table">
            <thead><tr><th>عنوان</th><th>تعداد علاقه‌مندان</th><th>وضعیت</th></tr></thead>
            <tbody>
            <?php foreach ($topics as $t): ?>
                <tr>
                    <td><?= $e($t['title']) ?></td><td><?= (int) $t['members'] ?></td>
                    <td><form method="post"><?= $token ?>
                        <button class="btn btn-sm <?= $t['is_active'] ? 'btn-success' : 'btn-secondary' ?>" name="toggle_id" value="<?= (int) $t['id'] ?>"><?= $t['is_active'] ? 'فعال' : 'غیرفعال' ?></button>
                    </form></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
