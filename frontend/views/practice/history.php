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

$this->title = Yii::t('app', 'Practice history') . ' - EnglishWithHai';
?>

<main class="history-page">
    <div class="history-shell">
        <header class="history-hero">
            <p class="history-eyebrow"><?= Html::encode(Yii::t('app', 'Practice history')) ?></p>
            <h1><?= Html::encode(Yii::t('app', 'Your completed activities')) ?></h1>
            <p><?= Html::encode(Yii::t('app', 'Review scores, answers, and feedback. Choose “Practice again” to repeat the same activity.')) ?></p>
        </header>

        <?= Html::beginForm(['/practice/history'], 'get', [
            'class' => 'history-filters',
            'data-error-message' => Yii::t('app', 'Unable to load practice history. Please try again.'),
        ]) ?>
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
        <p class="history-filter-error" role="alert" hidden></p>

        <?= $this->render('_history_results', [
            'course'       => $course,
            'dataProvider' => $dataProvider,
        ]) ?>
    </div>
</main>
