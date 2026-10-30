<?php

/** @var yii\web\View $this */

use yii\helpers\Html;

$founder = Yii::$app->params['founder'] ?? [];
$safeHttpUrl = static function ($value) {
    $value = trim((string)$value);
    $scheme = strtolower((string)parse_url($value, PHP_URL_SCHEME));

    return filter_var($value, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true)
        ? $value
        : '';
};
$email = filter_var(trim((string)($founder['email'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '';
$phone = trim((string)($founder['phone'] ?? ''));
$phoneHref = preg_replace('/[^\d+]/', '', $phone);
if (!preg_match('/^\+?\d{7,15}$/', $phoneHref)) {
    $phoneHref = '';
}
$contactLinks = array_values(array_filter([
    ['icon' => 'public', 'label' => 'Facebook', 'url' => $safeHttpUrl($founder['facebookUrl'] ?? ''), 'external' => true],
    ['icon' => 'photo_camera', 'label' => 'Instagram', 'url' => $safeHttpUrl($founder['instagramUrl'] ?? ''), 'external' => true],
    ['icon' => 'mail', 'label' => Yii::t('app', 'Email'), 'url' => $email === '' ? '' : 'mailto:' . $email, 'external' => false],
    ['icon' => 'call', 'label' => Yii::t('app', 'Phone'), 'url' => $phoneHref === '' ? '' : 'tel:' . $phoneHref, 'external' => false],
], static function ($link) {
    return $link['url'] !== '';
}));
?>

<?php if ($contactLinks): ?>
    <div class="flex flex-nowrap justify-center gap-1.5" aria-label="<?= Html::encode(Yii::t('app', 'Contact')) ?>">
        <?php foreach ($contactLinks as $link): ?>
            <a
                href="<?= Html::encode($link['url']) ?>"
                class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl border border-white/15 px-2.5 py-2 text-xs font-semibold text-white/70 transition hover:border-white/35 hover:text-white"
                style="text-decoration:none;"
                <?= $link['external'] ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
            >
                <span class="material-symbols-outlined text-base" aria-hidden="true"><?= Html::encode($link['icon']) ?></span>
                <?= Html::encode($link['label']) ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
