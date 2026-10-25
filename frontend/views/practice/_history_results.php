<?php

/** @var yii\web\View $this */
/** @var common\models\Course $course */
/** @var yii\data\ActiveDataProvider $dataProvider */

use yii\helpers\Html;
use yii\widgets\ListView;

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

<?= ListView::widget([
    'id' => 'history-results',
    'dataProvider' => $dataProvider,
    'itemView' => '_history_item',
    'options' => [
        'class' => 'history-results',
        'aria-live' => 'polite',
    ],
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
