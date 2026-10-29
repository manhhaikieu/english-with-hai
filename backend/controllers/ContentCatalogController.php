<?php

namespace backend\controllers;

use backend\models\SkillActivityForm;
use common\models\AdminAuditLog;
use common\models\ContentTopic;
use common\models\SkillActivity;
use Yii;
use yii\db\Expression;
use yii\filters\VerbFilter;
use yii\helpers\Inflector;
use yii\web\NotFoundHttpException;

class ContentCatalogController extends AdminController
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'verbs' => [
                'class'   => VerbFilter::class,
                'actions' => [
                    'save-topic'   => ['post'],
                    'toggle-topic' => ['post'],
                    'move-topic'   => ['post'],
                ],
            ],
        ]);
    }

    /**
     * @param $tab
     * @param $edit
     * @return string
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionIndex($tab = 'topics', $edit = null)
    {
        $tab        = in_array($tab, ['topics', 'levels', 'types'], true) ? $tab : 'topics';
        if ($edit === null) {
            $topicModel = new ContentTopic();
            $topicModel->sort_order = (int)ContentTopic::find()->max('sort_order') + 10;
        } else {
            $topicModel = $this->findTopic($edit);
        }

        return $this->render('index', [
            'tab'           => $tab,
            'topics'        => ContentTopic::find()->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'topicModel'    => $topicModel,
            'usageCounts'   => $this->topicUsageCounts(),
            'levels'        => $this->levelDefinitions(),
            'activityTypes' => SkillActivityForm::activityTypes(),
        ]);
    }

    /**
     * @param $id
     * @return string|\yii\web\Response
     * @throws \Throwable
     * @throws \yii\db\Exception
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionSaveTopic($id = null)
    {
        $topic = $id === null ? new ContentTopic() : $this->findTopic($id);
        $isNew = $topic->isNewRecord;
        if ($topic->load($this->request->post())) {
            if (trim((string)$topic->code) === '') {
                $topic->code = Inflector::slug($topic->name_en);
            }
            $transaction = Yii::$app->db->beginTransaction();
            try {
                $saved = $topic->save();
                if ($saved && !$isNew) {
                    // Keep the legacy text column synchronized during the staged topic_id migration.
                    SkillActivity::updateAll(['topic' => $topic->name_en], ['topic_id' => $topic->id]);
                }
                if ($saved) {
                    $transaction->commit();
                } else {
                    $transaction->rollBack();
                }
            } catch (\Throwable $exception) {
                $transaction->rollBack();
                throw $exception;
            }
            if ($saved) {
                AdminAuditLog::recordSafely($isNew ? 'content_topic_create' : 'content_topic_update', 'content_topic',
                    $topic->id, [
                        'code'   => $topic->code,
                        'status' => $topic->status,
                    ]);
                Yii::$app->session->setFlash('success', Yii::t('app', $isNew ? 'Topic created.' : 'Topic updated.'));
                return $this->redirect(['index', 'tab' => 'topics']);
            }
        }

        return $this->render('index', [
            'tab'           => 'topics',
            'topics'        => ContentTopic::find()->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'topicModel'    => $topic,
            'usageCounts'   => $this->topicUsageCounts(),
            'levels'        => $this->levelDefinitions(),
            'activityTypes' => SkillActivityForm::activityTypes(),
        ]);
    }

    /**
     * @param $id
     * @return \yii\web\Response
     * @throws \yii\db\Exception
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionToggleTopic($id)
    {
        $topic         = $this->findTopic($id);
        $topic->status = $topic->status === ContentTopic::STATUS_ACTIVE
            ? ContentTopic::STATUS_INACTIVE
            : ContentTopic::STATUS_ACTIVE;
        if ($topic->save(false, ['status', 'updated_at'])) {
            AdminAuditLog::recordSafely('content_topic_status', 'content_topic', $topic->id,
                ['status' => $topic->status]);
            Yii::$app->session->setFlash('success', Yii::t('app', 'Topic status updated.'));
        }
        return $this->redirect(['index', 'tab' => 'topics']);
    }

    /**
     * @param $id
     * @param $direction
     * @return \yii\web\Response
     * @throws \Throwable
     * @throws \yii\db\Exception
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionMoveTopic($id, $direction)
    {
        $topic     = $this->findTopic($id);
        $direction = $direction === 'up' ? 'up' : 'down';
        $operator  = $direction === 'up' ? '<' : '>';
        $order     = $direction === 'up' ? SORT_DESC : SORT_ASC;
        $neighbor  = ContentTopic::find()
                                 ->where([$operator, 'sort_order', $topic->sort_order])
                                 ->orderBy(['sort_order' => $order, 'id' => $order])
                                 ->one();
        if ($neighbor !== null) {
            $transaction = Yii::$app->db->beginTransaction();
            try {
                $currentOrder         = (int)$topic->sort_order;
                $topic->sort_order    = (int)$neighbor->sort_order;
                $neighbor->sort_order = $currentOrder;
                $topic->save(false, ['sort_order', 'updated_at']);
                $neighbor->save(false, ['sort_order', 'updated_at']);
                $transaction->commit();
            } catch (\Throwable $exception) {
                $transaction->rollBack();
                throw $exception;
            }
        }
        return $this->redirect(['index', 'tab' => 'topics']);
    }

    /**
     * @param $id
     * @return \common\models\ContentTopic
     * @throws \yii\web\NotFoundHttpException
     */
    private function findTopic($id)
    {
        $topic = ContentTopic::findOne((int)$id);
        if ($topic === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Topic not found.'));
        }
        return $topic;
    }

    /**
     * @return array
     */
    private function levelDefinitions()
    {
        $descriptions = [
            'A1' => Yii::t('app', 'Beginner: familiar words and very simple expressions.'),
            'A2' => Yii::t('app', 'Elementary: routine tasks and direct information exchange.'),
            'B1' => Yii::t('app', 'Intermediate: common situations at work, school and travel.'),
            'B2' => Yii::t('app', 'Upper intermediate: detailed interaction on concrete and abstract topics.'),
            'C1' => Yii::t('app', 'Advanced: flexible, effective and well-structured language use.'),
            'C2' => Yii::t('app', 'Proficient: precise comprehension and natural expression in complex contexts.'),
        ];
        $levels       = [];
        foreach (SkillActivity::getLevels() as $level) {
            $limits         = SkillActivity::getWritingParagraphLimits($level);
            $levels[$level] = [
                'description' => $descriptions[$level],
                'writing'     => $limits[0] . '–' . $limits[1] . ' ' . Yii::t('app', 'words'),
            ];
        }
        return $levels;
    }

    /**
     * @return array|array[]|\common\models\SkillActivity[]|\yii\db\ActiveRecord[]|\yii\db\T[]
     */
    private function topicUsageCounts()
    {
        return SkillActivity::find()
                            ->select(['topic_id', 'total' => new Expression('COUNT(*)')])
                            ->groupBy('topic_id')
                            ->indexBy('topic_id')
                            ->asArray()
                            ->all();
    }
}
