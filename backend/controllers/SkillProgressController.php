<?php

namespace backend\controllers;

use backend\models\SkillProgressSearch;
use backend\services\AdminLearnerService;
use common\models\SkillProgress;
use Yii;
use Throwable;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;

class SkillProgressController extends AdminController
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(),
            ['verbs' => ['class' => VerbFilter::class, 'actions' => ['rebuild' => ['post']]]]);
    }

    /**
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new SkillProgressSearch();
        return $this->render('index',
            ['searchModel' => $searchModel, 'dataProvider' => $searchModel->search($this->request->queryParams)]);
    }

    /**
     * @param $id
     * @return \yii\web\Response
     */
    public function actionRebuild($id)
    {
        try {
            (new AdminLearnerService())->rebuildProgress($this->findModel($id));
            Yii::$app->session->setFlash('success', Yii::t('app', 'Learner progress rebuilt from attempt history.'));
        } catch (Throwable $exception) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Unable to rebuild learner progress.'));
        }
        return $this->redirect($this->request->referrer ?: ['index']);
    }

    /**
     * @return \yii\console\Response|\yii\web\Response
     * @throws \yii\web\RangeNotSatisfiableHttpException
     */
    public function actionExport()
    {
        $search               = new SkillProgressSearch();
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
            Yii::t('app', 'Activity type'),
            Yii::t('app', 'Attempts'),
            Yii::t('app', 'Completed'),
            Yii::t('app', 'Last score'),
        ]);
        foreach ($provider->getModels() as $progress) {
            fputcsv($stream, [
                (int)$progress->id,
                $progress->user ? $progress->user->username : '',
                $progress->course ? $progress->course->title : '',
                $progress->skill,
                $progress->level,
                $progress->activity_type,
                (int)$progress->attempt_count,
                (int)$progress->completed_count,
                $progress->last_score,
            ]);
        }
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);
        return Yii::$app->response->sendContentAsFile($content, 'progress-' . date('Ymd-His') . '.csv',
            ['mimeType' => 'text/csv; charset=UTF-8', 'inline' => false]);
    }

    /**
     * @param $id
     * @return \common\models\SkillProgress
     * @throws \yii\web\NotFoundHttpException
     */
    private function findModel($id)
    {
        $model = SkillProgress::findOne((int)$id);
        if ($model !== null) {
            return $model;
        }
        throw new NotFoundHttpException(Yii::t('app', 'Progress record not found.'));
    }
}
