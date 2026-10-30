<?php

namespace backend\controllers;

use backend\models\GrammarQuestionSearch;
use common\models\AdminAuditLog;
use common\models\GrammarLesson;
use common\models\GrammarQuestion;
use common\models\GrammarTopic;
use Yii;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;

class GrammarQuestionController extends AdminController
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(),
            ['verbs' => ['class' => VerbFilter::class, 'actions' => ['approve' => ['POST'], 'disable' => ['POST']]]]);
    }

    /**
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new GrammarQuestionSearch();
        return $this->render('index', [
            'searchModel'  => $searchModel,
            'dataProvider' => $searchModel->search(Yii::$app->request->queryParams),
            'topicOptions' => GrammarTopic::find()->select('name_vi')->indexBy('id')->column(),
        ]);
    }

    /**
     * @param $topic_id
     * @return string|\yii\web\Response
     */
    public function actionCreate($topic_id = null)
    {
        $model = new GrammarQuestion([
            'topic_id'              => $topic_id,
            'type'                  => GrammarQuestion::TYPE_MULTIPLE_CHOICE,
            'scope'                 => GrammarQuestion::SCOPE_PRACTICE,
            'difficulty'            => 1,
            'source'                => GrammarLesson::SOURCE_MANUAL,
            'approval_status'       => GrammarQuestion::APPROVAL_PENDING,
            'status'                => GrammarQuestion::STATUS_ACTIVE,
            'options_json'          => "[]",
            'accepted_answers_json' => "[]",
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
    public function actionApprove($id)
    {
        $model                  = $this->findModel($id);
        $model->approval_status = GrammarQuestion::APPROVAL_APPROVED;
        $model->save(false, ['approval_status', 'updated_at']);
        AdminAuditLog::recordSafely('grammar_question_approve', 'grammar_question', $model->id);
        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    /**
     * @param $id
     * @return \yii\web\Response
     * @throws \yii\db\Exception
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionDisable($id)
    {
        $model         = $this->findModel($id);
        $model->status = GrammarQuestion::STATUS_INACTIVE;
        $model->save(false, ['status', 'updated_at']);
        AdminAuditLog::recordSafely('grammar_question_disable', 'grammar_question', $model->id);
        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    /**
     * @param $id
     * @return \common\models\GrammarQuestion
     * @throws \yii\web\NotFoundHttpException
     */
    private function findModel($id): GrammarQuestion
    {
        $model = GrammarQuestion::findOne((int)$id);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Grammar question not found.'));
        }
        return $model;
    }

    /**
     * @param \common\models\GrammarQuestion $model
     * @param bool                           $create
     * @return string|\yii\web\Response
     * @throws \yii\db\Exception
     */
    private function save(GrammarQuestion $model, bool $create)
    {
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            AdminAuditLog::recordSafely($create ? 'grammar_question_create' : 'grammar_question_update',
                'grammar_question', $model->id, ['status' => $model->status]);
            Yii::$app->session->setFlash('success',
                Yii::t('app', $create ? 'Grammar question created.' : 'Grammar question updated.'));
            return $this->redirect(['index', 'GrammarQuestionSearch' => ['topic_id' => $model->topic_id]]);
        }
        return $this->render($create ? 'create' : 'update', [
            'model'        => $model,
            'topicOptions' => GrammarTopic::find()->select('name_vi')->indexBy('id')->column(),
        ]);
    }
}
