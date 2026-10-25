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

$this->title = Yii::t('app', 'Practice history');
?>
<main class="practice-page learner-history-page">
    <div class="practice-shell">
        <section class="practice-hero learner-history-hero">
            <div>
                <a class="learner-back-link" href="<?= Url::to([
                        '/site/index',
                        'course_id' => (int)$course->id,
                        'level'     => $level !== '' ? $level : null,
                ]) ?>">← <?= Html::encode(Yii::t('app', 'Back to learning dashboard')) ?></a>
                <p class="practice-eyebrow"><?= Html::encode($course->getLocalizedTitle()) ?></p>
                <h1 class="practice-page-title"><?= Html::encode(Yii::t('app', 'Practice history')) ?></h1>
                <p class="practice-page-description"><?= Html::encode(Yii::t('app',
                            'Review previous answers, feedback, scores, and learning details.')) ?></p>
            </div>
        </section>

        <?= Html::beginForm(['/practice/history'], 'get', ['class' => 'learner-history-filters']) ?>
        <div>
            <label for="history-course"><?= Html::encode(Yii::t('app', 'Course')) ?></label>
            <?= Html::dropDownList('course_id', (int)$course->id,
                    ArrayHelper::map($courses, 'id', static function ($model) {
                        return $model->getLocalizedTitle();
                    }), ['id' => 'history-course']) ?>
        </div>
        <div>
            <label for="history-skill"><?= Html::encode(Yii::t('app', 'Skill')) ?></label>
            <?= Html::dropDownList('skill', $skill, ['' => Yii::t('app', 'All skills')] + $skillOptions,
                    ['id' => 'history-skill']) ?>
        </div>
        <div>
            <label for="history-level"><?= Html::encode(Yii::t('app', 'Level')) ?></label>
            <?= Html::dropDownList('level', $level, ['' => Yii::t('app', 'All levels')] + $levelOptions,
                    ['id' => 'history-level']) ?>
        </div>
        <button type="submit"><?= Html::encode(Yii::t('app', 'Apply filters')) ?></button>
        <?= Html::endForm() ?>

        <?= ListView::widget([
                'dataProvider' => $dataProvider,
                'itemView'     => '_history_item',
                'layout'       => "{summary}\n<div class=\"learner-history-list\">{items}</div>\n{pager}",
                'emptyText'    => '<div class="learner-dashboard-state learner-dashboard-state--empty"><span class="material-symbols-outlined notranslate" translate="no">history</span><p>'
                                  . Html::encode(Yii::t('app', 'No attempts match these filters yet.')) . '</p></div>',
                'summary'      => Yii::t('app', 'Showing {begin}–{end} of {totalCount} attempts'),
                'viewParams'   => ['course' => $course],
        ]) ?>
    </div>
</main>
