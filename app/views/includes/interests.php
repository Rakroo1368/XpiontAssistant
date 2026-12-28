<?php
/**
 * بخش علاقه‌مندی‌ها داخل فرم ثبت مخاطب.
 * $interestPhoneSource: انتخابگر CSS عنصری که شماره مخاطب را دارد.
 */
global $mysqli;
require_once BASE_PATH . '/app/services/InterestService.php';
try {
    $interestOptions = (new InterestService($mysqli))->options();
} catch (Throwable $e) {
    error_log('[interests] ' . $e->getMessage());
    $interestOptions = null; // جدول‌ها هنوز نصب نشده‌اند.
}
if ($interestOptions):
    $interestPhoneSource = $interestPhoneSource ?? '#customerPhone';
?>
<div class="interest-box border rounded p-2 mt-3" data-phone-source="<?= htmlspecialchars($interestPhoneSource, ENT_QUOTES, 'UTF-8') ?>"
     data-url="<?= BASE_URL ?>contact-interests">
    <input type="hidden" name="interests_phone" value="">
    <strong>علاقه‌مندی‌ها</strong>
    <?php foreach (['topics' => 'دسته کلی', 'categories' => 'دسته کالا'] as $group => $label): ?>
        <div class="small text-muted mt-2"><?= $label ?></div>
        <div class="d-flex flex-wrap gap-2" style="max-height:120px;overflow:auto">
            <?php foreach ($interestOptions[$group] as $option): ?>
                <label class="form-check-label">
                    <input type="checkbox" class="form-check-input" data-group="<?= $group ?>"
                           name="interest_<?= $group ?>[]" value="<?= (int) $option['id'] ?>">
                    <?= htmlspecialchars($option['title'], ENT_QUOTES, 'UTF-8') ?>
                </label>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
<script src="<?= BASE_URL ?>build/js/interests.js?ver=1" defer></script>
<?php endif; ?>
