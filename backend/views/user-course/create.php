<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\UserCourse $model */

$this->title = 'Create User Course';
$this->params['breadcrumbs'][] = ['label' => 'User Courses', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-course-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
