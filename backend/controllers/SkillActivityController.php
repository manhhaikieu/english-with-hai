<?php

namespace backend\controllers;

use backend\models\SkillActivityForm;
use backend\models\SkillActivityGenerateForm;
use backend\models\SkillActivitySearch;
use backend\services\AdminSkillActivityService;
use common\models\SkillActivity;
use Throwable;
use Yii;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class SkillActivityController extends AdminController
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'verbs' => [
                'class'   => VerbFilter::class,
                'actions' => [
                    'publish'   => ['post'],
                    'toggle-status' => ['post'],
                    'archive'   => ['post'],
                    'duplicate' => ['post'],
                    'bulk'      => ['post'],
                ],
            ],
        ]);
    }

    /**
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new SkillActivitySearch();
        $skillCounts = array_fill_keys(SkillActivity::getSkills(), 0);
        foreach (SkillActivity::find()
                     ->select(['skill', 'activity_count' => 'COUNT(*)'])
                     ->groupBy('skill')
                     ->asArray()
                     ->all() as $row) {
            if (isset($skillCounts[$row['skill']])) {
                $skillCounts[$row['skill']] = (int)$row['activity_count'];
            }
        }
        return $this->render('index', [
            'searchModel'   => $searchModel,
            'dataProvider'  => $searchModel->search($this->request->queryParams),
            'skillCounts'   => $skillCounts,
        ]);
    }

    /**
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $form = new SkillActivityForm();
        if ($form->load($this->request->post())) {
            $activity = (new AdminSkillActivityService())->save($form);
            if ($activity !== null) {
                Yii::$app->session->setFlash('success',
                    Yii::t('app', 'Activity created as {status}.', ['status' => Yii::t('app', $activity->status)]));
                return $this->redirect(['preview', 'id' => $activity->id]);
            }
        }
        return $this->render('create', ['model' => $form]);
    }

    /**
     * @param $id
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $activity = $this->findModel($id);
        $form     = new SkillActivityForm();
        $form->loadActivity($activity);
        if ($form->load($this->request->post())) {
            $saved = (new AdminSkillActivityService())->save($form, $activity);
            if ($saved !== null) {
                $message = (int)$saved->id === (int)$activity->id
                    ? Yii::t('app', 'Activity updated.')
                    : Yii::t('app',
                        'This activity already had attempts, so your content changes were saved as a new draft revision.');
                Yii::$app->session->setFlash('success', $message);
                return $this->redirect(['preview', 'id' => $saved->id]);
            }
        }
        return $this->render('update', [
            'model'    => $form,
            'activity' => $activity,
        ]);
    }

    /**
     * @param $id
     * @return string
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionPreview($id)
    {
        return $this->render('preview', ['model' => $this->findModel($id)]);
    }

    /**
     * @return string|\yii\web\Response
     */
    public function actionGenerate()
    {
        $form = new SkillActivityGenerateForm();
        if ($form->load($this->request->post()) && $form->validate()) {
            try {
                $activity = (new AdminSkillActivityService())->generate($form);
                if ($activity !== null) {
                    Yii::$app->session->setFlash('success',
                        Yii::t('app', 'AI activity generated as a draft for review.'));
                    return $this->redirect(['preview', 'id' => $activity->id]);
                }
            } catch (Throwable $exception) {
                Yii::error($exception, __METHOD__);
                $form->addError('topic', Yii::t('app', 'AI generation failed. Please try again later.'));
            }
        }
        return $this->render('generate', ['model' => $form]);
    }

    /**
     * @param $id
     * @return \yii\web\Response
     */
    public function actionDuplicate($id)
    {
        try {
            $copy = (new AdminSkillActivityService())->duplicate($this->findModel($id));
            Yii::$app->session->setFlash('success', Yii::t('app', 'A draft copy was created.'));
            return $this->redirect(['update', 'id' => $copy->id]);
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->session->setFlash('error', Yii::t('app', 'The activity could not be duplicated.'));
            return $this->redirect(['index']);
        }
    }

    /**
     * @param $id
     * @return \yii\web\Response
     */
    public function actionPublish($id)
    {
        return $this->changeStatus($id, SkillActivity::STATUS_ACTIVE);
    }

    /**
     * @param $id
     * @return \yii\web\Response
     */
    public function actionArchive($id)
    {
        return $this->changeStatus($id, SkillActivity::STATUS_ARCHIVED);
    }

    /**
     * Toggles learner visibility without reloading the admin page.
     *
     * @param int $id
     * @return array
     * @throws \yii\web\BadRequestHttpException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionToggleStatus($id)
    {
        $activity = $this->findModel($id);
        if (!in_array($activity->status, [SkillActivity::STATUS_ACTIVE, SkillActivity::STATUS_INACTIVE], true)) {
            throw new BadRequestHttpException(Yii::t('app', 'Only active or inactive activities can be toggled.'));
        }

        $status = $activity->status === SkillActivity::STATUS_ACTIVE
            ? SkillActivity::STATUS_INACTIVE
            : SkillActivity::STATUS_ACTIVE;
        (new AdminSkillActivityService())->changeStatus($activity, $status);

        Yii::$app->response->format = Response::FORMAT_JSON;
        return [
            'success' => true,
            'status' => $status,
            'label' => Yii::t('app', $status),
        ];
    }

    /**
     * @return \yii\web\Response
     */
    public function actionBulk()
    {
        $ids    = (array)$this->request->post('selection', []);
        $action = (string)$this->request->post('bulk_action', '');
        $statusMap = [
            'publish' => SkillActivity::STATUS_ACTIVE,
            'draft' => SkillActivity::STATUS_DRAFT,
            'archive' => SkillActivity::STATUS_ARCHIVED,
        ];
        $status = $statusMap[$action] ?? null;
        if ($status === null || !$ids) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Select activities and a valid bulk action.'));
            return $this->redirect(['index']);
        }
        $count = (new AdminSkillActivityService())->bulkChangeStatus($ids, $status);
        Yii::$app->session->setFlash('success', Yii::t('app', '{count} activities updated.', ['count' => $count]));
        return $this->redirect(['index']);
    }

    /**
     * @param $id
     * @param $status
     * @return \yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    private function changeStatus($id, $status)
    {
        (new AdminSkillActivityService())->changeStatus($this->findModel($id), $status);
        Yii::$app->session->setFlash('success', Yii::t('app', 'Activity status updated.'));
        return $this->redirect($this->request->referrer ?: ['index']);
    }

    /**
     * @param $id
     * @return \common\models\SkillActivity
     * @throws \yii\web\NotFoundHttpException
     */
    private function findModel($id)
    {
        $model = SkillActivity::findOne((int)$id);
        if ($model === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Activity not found.'));
        }
        return $model;
    }
}
