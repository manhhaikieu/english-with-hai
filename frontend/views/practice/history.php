<?php

/** @var yii\web\View $this */
/** @var common\models\Course $course */
/** @var common\models\Course[] $courses */
/** @var string $skill */
/** @var string $level */
/** @var array $skillOptions */
/** @var array $levelOptions */
/** @var yii\data\ActiveDataProvider $dataProvider */

use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ListView;

$this->title = Yii::t('app', 'Practice history') . ' - EnglishWithHai';

$tableHeader = Html::tag('div',
    Html::tag('span', Html::encode(Yii::t('app', 'Exercises')))
    . Html::tag('span', Html::encode(Yii::t('app', 'Skill')))
    . Html::tag('span', Html::encode(Yii::t('app', 'Proficiency level')))
    . Html::tag('span', Html::encode(Yii::t('app', 'Date')))
    . Html::tag('span', Html::encode(Yii::t('app', 'Score')))
    . Html::tag('span', Html::encode(Yii::t('app', 'Status')))
    . Html::tag('span', Html::encode(Yii::t('app', 'Actions')), ['class' => 'history-actions-heading']),
    ['class' => 'history-table-head', 'aria-hidden' => 'true']
);
?>

<main class="history-page">
    <div class="history-shell">
        <header class="history-hero">
            <p class="history-eyebrow"><?= Html::encode(Yii::t('app', 'Practice history')) ?></p>
            <h1><?= Html::encode(Yii::t('app', 'Your completed activities')) ?></h1>
            <p><?= Html::encode(Yii::t('app', 'Review scores, answers, and feedback. Choose “Practice again” to repeat the same activity.')) ?></p>
        </header>

        <?= Html::beginForm(['/practice/history'], 'get', ['class' => 'history-filters']) ?>
            <div class="history-filter-field">
                <label for="history-course"><?= Html::encode(Yii::t('app', 'Course')) ?></label>
                <?= Html::dropDownList('course_id', (int)$course->id,
                    ArrayHelper::map($courses, 'id', static function ($model) {
                        return $model->getLocalizedTitle();
                    }), [
                        'id' => 'history-course',
                        'class' => 'js-history-filter-control',
                    ]) ?>
            </div>
            <div class="history-filter-field">
                <label for="history-skill"><?= Html::encode(Yii::t('app', 'Skill')) ?></label>
                <?= Html::dropDownList('skill', $skill, ['' => Yii::t('app', 'All skills')] + $skillOptions, [
                    'id' => 'history-skill',
                    'class' => 'js-history-filter-control',
                ]) ?>
            </div>
            <div class="history-filter-field">
                <label for="history-level"><?= Html::encode(Yii::t('app', 'Proficiency level')) ?></label>
                <?= Html::dropDownList('level', $level, ['' => Yii::t('app', 'All levels')] + $levelOptions, [
                    'id' => 'history-level',
                    'class' => 'js-history-filter-control',
                ]) ?>
            </div>
            <a class="history-clear-link" href="<?= Url::to(['/practice/history', 'course_id' => (int)$course->id]) ?>">
                <?= Html::encode(Yii::t('app', 'Clear filters')) ?>
            </a>
            <button type="submit" class="history-filter-submit"><?= Html::encode(Yii::t('app', 'Apply filters')) ?></button>
        <?= Html::endForm() ?>

        <?= ListView::widget([
            'dataProvider' => $dataProvider,
            'itemView' => '_history_item',
            'options' => ['class' => 'history-results'],
            'itemOptions' => ['class' => 'history-item-wrap'],
            'layout' => '<div class="history-table">'
                . $tableHeader
                . '<div class="history-table-body">{items}</div>'
                . '<footer class="history-table-footer">{summary}{pager}</footer>'
                . '</div>',
            'emptyText' => '<div class="history-empty-state"><span class="material-symbols-outlined notranslate" translate="no">history</span><p>'
                . Html::encode(Yii::t('app', 'No attempts match these filters yet.')) . '</p></div>',
            'summary' => Yii::t('app', 'Showing {begin}–{end} of {totalCount} attempts'),
            'summaryOptions' => ['class' => 'history-summary'],
            'pager' => [
                'prevPageLabel' => '‹',
                'nextPageLabel' => '›',
                'maxButtonCount' => 5,
                'hideOnSinglePage' => false,
                'linkOptions' => ['class' => 'page-link'],
                'disabledListItemSubTagOptions' => ['class' => 'page-link'],
                'options' => ['class' => 'pagination history-pagination'],
            ],
            'viewParams' => ['course' => $course],
        ]) ?>
    </div>
</main>
