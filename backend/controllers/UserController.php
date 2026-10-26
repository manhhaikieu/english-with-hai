<?php

namespace backend\controllers;

use backend\models\SkillAttemptSearch;
use backend\models\SkillProgressSearch;
use backend\models\UserSearch;
use backend\services\AdminLearnerService;
use common\models\User;
use Throwable;
use Yii;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;

class UserController extends AdminController
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'verbs' => ['class' => VerbFilter::class, 'actions' => [
                'toggle-status' => ['post'],
                'toggle-lock' => ['post'],
                'toggle-admin' => ['post'],
            ]],
        ]);
    }

    /**
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new UserSearch();
        $service = new AdminLearnerService();
        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $searchModel->search($this->request->queryParams),
            'counts' => $service->getLearnerCounts(),
        ]);
    }

    /**
     * @param $id
     * @return string
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionView($id)
    {
        $model          = $this->findModel($id);
        $attemptSearch  = new SkillAttemptSearch();
        $progressSearch = new SkillProgressSearch();
        return $this->render('view', [
            'model'            => $model,
            'summary'          => (new AdminLearnerService())->getLearnerSummary($model),
            'attemptSearch'    => $attemptSearch,
            'attemptProvider'  => $attemptSearch->search($this->request->queryParams, $model->id),
            'progressSearch'   => $progressSearch,
            'progressProvider' => $progressSearch->search($this->request->queryParams, $model->id),
        ]);
    }

    public function actionToggleLock($id)
    {
        $model = $this->findModel($id);
        try {
            (new AdminLearnerService())->setLocked($model, (int)$model->status !== User::STATUS_DELETED);
            $message = Yii::t('app', 'Learner status updated.');
            if ($this->request->isAjax) {
                return $this->asJson(['success' => true, 'message' => $message, 'status' => (int)$model->status]);
            }
            Yii::$app->session->setFlash('success', $message);
        } catch (Throwable $exception) {
            if ($this->request->isAjax) {
                Yii::$app->response->statusCode = 422;
                return $this->asJson(['success' => false, 'message' => $exception->getMessage()]);
            }
            Yii::$app->session->setFlash('error', $exception->getMessage());
        }
        return $this->redirect($this->request->referrer ?: ['index']);
    }

    /**
     * @param $id
     * @return \yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionToggleStatus($id)
    {
        $model = $this->findModel($id);
        try {
            (new AdminLearnerService())->setActive($model, (int)$model->status !== User::STATUS_ACTIVE);
            $message = Yii::t('app', 'Learner status updated.');
            if ($this->request->isAjax) {
                return $this->asJson(['success' => true, 'message' => $message, 'status' => (int)$model->status]);
            }
            Yii::$app->session->setFlash('success', $message);
        } catch (Throwable $exception) {
            if ($this->request->isAjax) {
                Yii::$app->response->statusCode = 422;
                return $this->asJson(['success' => false, 'message' => $exception->getMessage()]);
            }
            Yii::$app->session->setFlash('error', $exception->getMessage());
        }
        return $this->redirect($this->request->referrer ?: ['index']);
    }

    /**
     * @param $id
     * @return \yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionToggleAdmin($id)
    {
        $model = $this->findModel($id);
        try {
            (new AdminLearnerService())->setAdmin($model, !(bool)$model->is_admin);
            Yii::$app->session->setFlash('success', Yii::t('app', 'Administrator access updated.'));
        } catch (Throwable $exception) {
            Yii::$app->session->setFlash('error', $exception->getMessage());
        }
        return $this->redirect($this->request->referrer ?: ['index']);
    }

    /**
     * @return \yii\console\Response|\yii\web\Response
     * @throws \yii\base\InvalidConfigException
     */
    public function actionExport()
    {
        $search = new UserSearch();
        $provider = $search->search($this->request->queryParams);
        $provider->pagination = false;
        $provider->query->limit(10000);
        $rows = [['ID', Yii::t('app', 'Username'), Yii::t('app', 'Email'), Yii::t('app', 'Status'), Yii::t('app', 'Administrator'), Yii::t('app', 'Created At')]];
        foreach ($provider->getModels() as $user) {
            $rows[] = [(int)$user->id, (string)$user->username, (string)$user->email,
                $this->statusLabel((int)$user->status), $user->is_admin ? Yii::t('app', 'Yes') : Yii::t('app', 'No'),
                Yii::$app->formatter->asDatetime($user->created_at, 'php:Y-m-d H:i:s')];
        }
        return $this->sendCsv('learners-' . date('Ymd-His') . '.csv', $rows);
    }

    /**
     * @param $id
     * @return \common\models\User
     * @throws \yii\web\NotFoundHttpException
     */
    protected function findModel($id)
    {
        $model = User::findOne((int)$id);
        if ($model !== null) {
            return $model;
        }
        throw new NotFoundHttpException(Yii::t('app', 'Learner not found.'));
    }

    /**
     * @param $status
     * @return mixed|string
     */
    private function statusLabel($status)
    {
        return [User::STATUS_ACTIVE => Yii::t('app', 'Active'), User::STATUS_INACTIVE => Yii::t('app', 'Inactive'), User::STATUS_DELETED => Yii::t('app', 'Blocked')][$status] ?? Yii::t('app', 'Unknown');
    }

    /**
     * @param       $filename
     * @param array $rows
     * @return \yii\console\Response|\yii\web\Response
     * @throws \yii\web\RangeNotSatisfiableHttpException
     */
    private function sendCsv($filename, array $rows)
    {
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);
        return Yii::$app->response->sendContentAsFile($content, $filename, ['mimeType' => 'text/csv; charset=UTF-8', 'inline' => false]);
    }
}
