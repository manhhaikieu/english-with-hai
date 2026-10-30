<?php

/** @var yii\web\View $this */
/** @var bool $active */
/** @var array $items */

use yii\helpers\Html;
use yii\helpers\Url;

$toggleClass = $active ? 'site-nav-link is-active' : 'site-nav-link';
?>

<div class="course-nav-menu js-course-nav-menu">
    <div class="course-nav-toggle <?= Html::encode($toggleClass) ?>">
        <a class="course-nav-primary-link" href="<?= Url::to(['/course/index']) ?>"><?= Html::encode(Yii::t('app', 'Courses')) ?></a>
        <button
            type="button"
            class="course-nav-dropdown-toggle js-course-nav-toggle"
            aria-expanded="false"
            aria-haspopup="true"
            aria-label="<?= Html::encode(Yii::t('app', 'Open course menu')) ?>"
        >
            <span class="course-nav-chevron material-symbols-outlined notranslate" translate="no">expand_more</span>
        </button>
    </div>

    <div class="course-nav-dropdown js-course-nav-dropdown">
        <?php foreach ($items as $item): ?>
            <?= Html::a(
                Html::tag('span', Html::encode($item['icon']), ['class' => 'course-nav-icon'])
                . Html::tag('span', Html::encode($item['label']), ['class' => 'course-nav-label']),
                $item['route'],
                [
                    'class' => trim('course-nav-item ' . $item['class']),
                ]
            ) ?>
        <?php endforeach; ?>
    </div>
</div>
