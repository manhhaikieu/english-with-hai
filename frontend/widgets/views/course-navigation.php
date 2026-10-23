<?php

/** @var yii\web\View $this */
/** @var bool $active */
/** @var array $items */

use yii\helpers\Html;

$toggleClass = $active ? 'site-nav-link is-active' : 'site-nav-link';
?>

<div class="course-nav-menu js-course-nav-menu">
    <button
        type="button"
        class="course-nav-toggle js-course-nav-toggle <?= Html::encode($toggleClass) ?>"
        aria-expanded="false"
        aria-haspopup="true"
    >
        <span><?= Html::encode(Yii::t('app', 'Courses')) ?></span>
        <span class="course-nav-chevron material-symbols-outlined notranslate" translate="no">expand_more</span>
    </button>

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
