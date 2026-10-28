<?php

namespace backend\controllers;

use common\components\CourseImageStorage;
use common\models\Course;
use common\models\CourseInviteCode;
use backend\models\CourseSearch;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\helpers\FileHelper;
use yii\web\UploadedFile;
use Yii;

/**
 * CourseController implements the CRUD actions for Course model.
 */
class CourseController extends AdminController
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class'   => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                        'image'  => ['GET', 'HEAD'],
                        'revoke-code' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all Course models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel  = new CourseSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);
        $createModel  = new Course();

        if ($this->request->isPost && $createModel->load($this->request->post())) {
            $createModel->image_upload = UploadedFile::getInstance($createModel, 'image_upload');
            if ($createModel->image_upload !== null) {
                $createModel->image = null;
            }
            if ($createModel->validate()) {
                $uploadedPath = null;
                if ($createModel->image_upload !== null) {
                    $uploadedPath = $this->storeCourseImage($createModel);
                }
                if (!$createModel->hasErrors() && $createModel->save(false)) {
                    Yii::$app->session->setFlash('success', Yii::t('app', 'Course created successfully.'));
                    return $this->redirect(['index']);
                }
                if ($uploadedPath !== null && is_file($uploadedPath)) {
                    @unlink($uploadedPath);
                }
            }
        }

        return $this->render('index', [
            'searchModel'  => $searchModel,
            'dataProvider' => $dataProvider,
            'createModel'  => $createModel,
        ]);
    }

    /**
     * Stores a validated illustration and assigns a domain-independent media reference.
     *
     * @return string|null Absolute file path, or null when storage failed.
     */
    private function storeCourseImage(Course $model)
    {
        try {
            $stored = (new CourseImageStorage())->store($model->image_upload);
            if ($stored === null) {
                $model->addError('image_upload', Yii::t('app', 'Unable to save the uploaded image.'));
                return null;
            }
            $model->image = Course::IMAGE_STORAGE_PREFIX . $stored['key'];
            return $stored['path'];
        } catch (\Throwable $exception) {
            Yii::error($exception, __METHOD__);
            $model->addError('image_upload', Yii::t('app', 'Unable to save the uploaded image.'));
            return null;
        }
    }

    /**
     * Streams an image from persistent course media storage.
     */
    public function actionImage($key)
    {
        $path = (new CourseImageStorage())->resolve($key);
        if ($path === null) {
            throw new NotFoundHttpException('The requested image does not exist.');
        }

        Yii::$app->response->headers->set('Cache-Control', 'public, max-age=31536000, immutable');
        return Yii::$app->response->sendFile($path, basename($path), [
            'mimeType' => FileHelper::getMimeType($path),
            'inline'   => true,
        ]);
    }

    /**
     * Displays a single Course model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Course model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Course();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Course model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->image_upload = UploadedFile::getInstance($model, 'image_upload');
            if ($model->image_upload !== null) {
                $model->image = null;
            }
            $activeCodeCount = CourseInviteCode::find()
                ->where(['course_id' => $model->id, 'is_active' => true])
                ->count();
            $plainCode = trim((string)$model->enrollment_code);
            $model->validate();
            if ($model->access_mode === Course::ACCESS_CODE && !$activeCodeCount && $plainCode === '') {
                $model->addError('enrollment_code', Yii::t('app', 'Enter an enrollment code to require one.'));
            }
            if ($plainCode !== '' && trim((string)$model->invite_code_label) === '') {
                $model->addError('invite_code_label', Yii::t('app', 'Give this code a label so it is easy to manage.'));
            }
            if (!$model->hasErrors()) {
                $uploadedPath = null;
                if ($model->image_upload !== null) {
                    $uploadedPath = $this->storeCourseImage($model);
                }
                if (!$model->hasErrors()) {
                    $inviteCode = null;
                    if ($plainCode !== '') {
                        $inviteCode = new CourseInviteCode([
                            'course_id'  => $model->id,
                            'label'      => trim((string)$model->invite_code_label),
                            'plain_code' => $plainCode,
                            'expires_on' => $model->invite_code_expires_on,
                            'max_uses'   => $model->invite_code_max_uses ?: null,
                            'created_by' => Yii::$app->user->id,
                        ]);
                        if (!$inviteCode->validate()) {
                            foreach ($inviteCode->getErrors() as $attribute => $errors) {
                                $target = $attribute === 'label' ? 'invite_code_label'
                                    : ($attribute === 'expires_on' ? 'invite_code_expires_on'
                                        : ($attribute === 'max_uses' ? 'invite_code_max_uses' : 'enrollment_code'));
                                foreach ($errors as $error) {
                                    $model->addError($target, $error);
                                }
                            }
                        }
                    }

                    if (!$model->hasErrors()) {
                        $transaction = Yii::$app->db->beginTransaction();
                        try {
                            $model->save(false);
                            if ($model->access_mode === Course::ACCESS_FREE) {
                                CourseInviteCode::updateAll(['is_active' => false], ['course_id' => $model->id]);
                            } elseif ($inviteCode !== null) {
                                $inviteCode->save(false);
                            }
                            $transaction->commit();
                            Yii::$app->session->setFlash('success', Yii::t('app', 'Course changes saved.'));
                            return $this->redirect(['update', 'id' => $model->id]);
                        } catch (\Throwable $exception) {
                            $transaction->rollBack();
                            Yii::error($exception, __METHOD__);
                            $model->addError('enrollment_code', Yii::t('app', 'Unable to save the enrollment settings.'));
                        }
                    }
                }
                if ($uploadedPath !== null && is_file($uploadedPath)) {
                    @unlink($uploadedPath);
                }
            }
        }

        return $this->render('update', [
            'model'       => $model,
            'inviteCodes' => CourseInviteCode::find()
                ->where(['course_id' => $model->id])
                ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
                ->all(),
        ]);
    }

    public function actionRevokeCode($id, $course_id)
    {
        $course = $this->findModel($course_id);
        $code   = CourseInviteCode::findOne(['id' => $id, 'course_id' => $course->id]);
        if ($code === null) {
            throw new NotFoundHttpException('The requested enrollment code does not exist.');
        }

        $code->is_active = false;
        $code->save(false, ['is_active', 'updated_at']);
        Yii::$app->session->setFlash('success', Yii::t('app', 'Enrollment code revoked.'));
        return $this->redirect(['update', 'id' => $course->id]);
    }

    /**
     * Deletes an existing Course model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Course model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Course the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Course::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
