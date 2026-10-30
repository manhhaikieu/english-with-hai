<?php

namespace backend\controllers;

use backend\models\GrammarTopicSearch;
use common\models\AdminAuditLog;
use common\models\GrammarTopic;
use Yii;
use yii\filters\VerbFilter;
use yii\helpers\Inflector;
use yii\web\NotFoundHttpException;

class GrammarTopicController extends AdminController
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(),
            ['verbs' => ['class' => VerbFilter::class, 'actions' => ['delete' => ['POST']]]]);
    }

    /**
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new GrammarTopicSearch();
        return $this->render('index',
            ['searchModel' => $searchModel, 'dataProvider' => $searchModel->search(Yii::$app->request->queryParams)]);
    }

    /**
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new GrammarTopic([
            'sort_order' => (int)GrammarTopic::find()->max('sort_order') + 10,
            'status'     => GrammarTopic::STATUS_DRAFT,
        ]);
        return $this->save($model, true);
    }

    /**
     * @param $id
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        return $this->save($this->findModel($id), false);
    }

    /**
     * @param $id
     * @return \yii\web\Response
     * @throws \yii\db\Exception
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model         = $this->findModel($id);
        $model->status = GrammarTopic::STATUS_ARCHIVED;
        $model->save(false, ['status', 'updated_at']);
        AdminAuditLog::recordSafely('grammar_topic_archive', 'grammar_topic', $model->id, ['slug' => $model->slug]);
        return $this->redirect(['index']);
    }

    /**
     * @param \common\models\GrammarTopic $model
     * @param bool                        $create
     * @return string|\yii\web\Response
     * @throws \yii\db\Exception
     */
    private function save(GrammarTopic $model, bool $create)
    {
        if ($model->load(Yii::$app->request->post())) {
            if (trim((string)$model->slug) === '') {
                $model->slug = Inflector::slug($model->name_en);
            }
            if ($model->save()) {
                AdminAuditLog::recordSafely($create ? 'grammar_topic_create' : 'grammar_topic_update', 'grammar_topic',
                    $model->id, ['status' => $model->status]);
                Yii::$app->session->setFlash('success',
                    Yii::t('app', $create ? 'Grammar topic created.' : 'Grammar topic updated.'));
                return $this->redirect(['index']);
            }
        }
        return $this->render($create ? 'create' : 'update', ['model' => $model]);
    }

    /**
     * @param $id
     * @return \common\models\GrammarTopic
     * @throws \yii\web\NotFoundHttpException
     */
    private function findModel($id): GrammarTopic
    {
        $model = GrammarTopic::findOne((int)$id);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Grammar topic not found.'));
        }
        return $model;
    }
}
