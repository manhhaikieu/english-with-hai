<?php

namespace backend\controllers;

use common\models\AdminAuditLog;
use common\models\GrammarLesson;
use common\models\GrammarTopic;
use Yii;
use yii\web\NotFoundHttpException;

class GrammarLessonController extends AdminController
{
    /**
     * @param $topic_id
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionCreate($topic_id)
    {
        $topic        = $this->findTopic($topic_id);
        $emptySection = ['title_vi' => '', 'title_en' => '', 'body_vi' => '', 'body_en' => '', 'examples' => []];
        $model        = new GrammarLesson([
            'topic_id'        => $topic->id,
            'position'        => (int)GrammarLesson::find()->where(['topic_id' => $topic->id])->max('position') + 1,
            'status'          => GrammarLesson::STATUS_DRAFT,
            'source'          => GrammarLesson::SOURCE_MANUAL,
            'approval_status' => GrammarLesson::APPROVAL_PENDING,
            'content_json'    => json_encode(array_fill_keys(GrammarLesson::STEP_KEYS, $emptySection),
                JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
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
        $model = GrammarLesson::findOne((int)$id);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Grammar lesson not found.'));
        }
        return $this->save($model, false);
    }

    /**
     * @param \common\models\GrammarLesson $model
     * @param bool                         $create
     * @return string|\yii\web\Response
     * @throws \yii\db\Exception
     * @throws \yii\web\NotFoundHttpException
     */
    private function save(GrammarLesson $model, bool $create)
    {
        $loaded = $model->load(Yii::$app->request->post());
        if ($loaded) {
            if ($model->status === GrammarLesson::STATUS_PUBLISHED && $model->published_at === null) {
                $model->published_at = time();
            }
        }
        if ($loaded && $model->save()) {
            AdminAuditLog::recordSafely($create ? 'grammar_lesson_create' : 'grammar_lesson_update', 'grammar_lesson',
                $model->id, ['status' => $model->status]);
            Yii::$app->session->setFlash('success',
                Yii::t('app', $create ? 'Grammar lesson created.' : 'Grammar lesson updated.'));
            return $this->redirect(['/grammar-topic/update', 'id' => $model->topic_id]);
        }
        return $this->render($create ? 'create' : 'update',
            ['model' => $model, 'topic' => $model->topic ?: $this->findTopic($model->topic_id)]);
    }

    /**
     * @param $id
     * @return \common\models\GrammarTopic
     * @throws \yii\web\NotFoundHttpException
     */
    private function findTopic($id): GrammarTopic
    {
        $topic = GrammarTopic::findOne((int)$id);
        if ($topic === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Grammar topic not found.'));
        }
        return $topic;
    }
}
