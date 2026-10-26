<?php

namespace backend\controllers;

use backend\models\SkillAttemptSearch;
use backend\services\AdminLearnerService;
use common\models\SkillAttempt;
use Yii;
use yii\web\NotFoundHttpException;

class SkillAttemptController extends AdminController
{
    /**
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new SkillAttemptSearch();
        return $this->render('index',
            ['searchModel' => $searchModel, 'dataProvider' => $searchModel->search($this->request->queryParams)]);
    }

    /**
     * @param $id
     * @return string
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionView($id)
    {
        $model   = $this->findModel($id);
        $service = new AdminLearnerService();
        return $this->render('view', [
            'model'    => $model,
            'answer'   => $service->decodeJson($model->answer_json),
            'feedback' => $service->decodeJson($model->feedback_json),
            'metadata' => $service->decodeJson($model->ai_metadata_json, true),
        ]);
    }

    /**
     * @return \yii\console\Response|\yii\web\Response
     * @throws \yii\web\RangeNotSatisfiableHttpException
     */
    public function actionExport()
    {
        $search               = new SkillAttemptSearch();
        $provider             = $search->search($this->request->queryParams);
        $provider->pagination = false;
        $provider->query->limit(10000);
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, [
            'ID',
            Yii::t('app', 'Learner'),
            Yii::t('app', 'Course'),
            Yii::t('app', 'Skill'),
            Yii::t('app', 'Level'),
            Yii::t('app', 'Score'),
            Yii::t('app', 'Duration'),
            Yii::t('app', 'Submitted at'),
        ]);
        foreach ($provider->getModels() as $attempt) {
            fputcsv($stream, [
                (int)$attempt->id,
                $attempt->user ? $attempt->user->username : '',
                $attempt->course ? $attempt->course->title : '',
                $attempt->skill,
                $attempt->level,
                $attempt->score,
                (int)$attempt->duration_seconds,
                date('Y-m-d H:i:s', (int)$attempt->created_at),
            ]);
        }
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);
        return Yii::$app->response->sendContentAsFile($content, 'attempts-' . date('Ymd-His') . '.csv',
            ['mimeType' => 'text/csv; charset=UTF-8', 'inline' => false]);
    }

    /**
     * @param $id
     * @return array|\common\models\SkillAttempt|\yii\db\ActiveRecord|\yii\db\T
     * @throws \yii\web\NotFoundHttpException
     */
    private function findModel($id)
    {
        $model = SkillAttempt::find()->with(['user', 'course', 'activity'])->where(['id' => (int)$id])->one();
        if ($model !== null) {
            return $model;
        }
        throw new NotFoundHttpException(Yii::t('app', 'Practice attempt not found.'));
    }
}
