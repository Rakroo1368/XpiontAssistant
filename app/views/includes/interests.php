<?php
/**
 * بخش علاقه‌مندی‌ها داخل فرم ثبت مخاطب.
 * $interestPhoneSource: انتخابگر CSS عنصری که شماره مخاطب را دارد.
 * $interestAsSection: در مودال مشتری به شکل بخش آکاردئونی جدا نمایش داده می‌شود.
 */
global $mysqli;
require_once BASE_PATH . '/app/services/InterestService.php';
try {
    $interestOptions = (new InterestService($mysqli))->options();
} catch (Throwable $e) {
    error_log('[interests] ' . $e->getMessage());
    $interestOptions = null; // جدول‌ها هنوز نصب نشده‌اند.
}
$interestPhoneSource = $interestPhoneSource ?? '#customerPhone';
$interestAsSection = $interestAsSection ?? false;
if ($interestOptions):
?>
<div class="interest-box <?= $interestAsSection ? 'card section-card mt-3' : 'mt-3' ?>"
     data-phone-source="<?= htmlspecialchars($interestPhoneSource, ENT_QUOTES, 'UTF-8') ?>"
     data-url="<?= BASE_URL ?>contact-interests"
     data-script="<?= BASE_URL ?>build/js/tom-select.complete.min.js">
    <input type="hidden" name="interests_phone" value="">
    <?php if ($interestAsSection): ?>
        <div class="card-header section-toggle interest-toggle">
            <span class="fw-bold">علاقه‌مندی‌ها</span>
            <span class="toggle-badge interest-icon">+</span>
        </div>
    <?php else: ?>
        <strong class="d-block mb-1">علاقه‌مندی‌ها</strong>
    <?php endif; ?>
    <div class="<?= $interestAsSection ? 'card-body interest-body' : '' ?>" <?= $interestAsSection ? 'style="display:none"' : '' ?>>
        <?php foreach (['topics' => 'دسته کلی', 'categories' => 'دسته کالا'] as $group => $label): ?>
            <label class="form-label mt-2"><?= $label ?></label>
            <select multiple data-group="<?= $group ?>" name="interest_<?= $group ?>[]" placeholder="جستجو و انتخاب...">
                <?php foreach ($interestOptions[$group] as $option): ?>
                    <option value="<?= (int) $option['id'] ?>"><?= htmlspecialchars($option['title'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        <?php endforeach; ?>
    </div>
</div>
<script src="<?= BASE_URL ?>build/js/interests.js?ver=2" defer></script>
<?php endif;
unset($interestAsSection);
