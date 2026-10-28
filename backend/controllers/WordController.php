<?php

namespace backend\controllers;

use common\components\CourseImageStorage;
use common\models\Word;
use backend\models\WordSearch;
use Yii;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\helpers\FileHelper;
use yii\web\UploadedFile;

/**
 * WordController implements the CRUD actions for Word model.
 */
class WordController extends AdminController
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
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all Word models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel  = new WordSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel'  => $searchModel,
            'dataProvider' => $dataProvider,
            'counts'       => $searchModel->getSummaryCounts(),
        ]);
    }

    /**
     * Displays a single Word model.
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
     * Creates a new Word model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Word();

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
     * Updates an existing Word model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model                  = $this->findModel($id);
        $model->audio_mode      = $model->usesSynthesizedAudio() ? 'speech' : 'url';
        $model->speech_language = $model->getSpeechLanguage();
        $model->audio_url       = $model->getRecordedAudioUrl();

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->image_upload = UploadedFile::getInstance($model, 'image_upload');
            $model->audio        = $model->audio_mode === 'speech'
                ? Word::AUDIO_SPEECH_PREFIX . $model->speech_language
                : trim((string)$model->audio_url);
            if ($model->image_upload !== null) {
                $model->image = null;
            }
            if ($model->validate()) {
                $uploadedPath = null;
                if ($model->image_upload !== null) {
                    $stored = (new CourseImageStorage())->store($model->image_upload);
                    if ($stored === null) {
                        $model->addError('image_upload', Yii::t('app', 'Unable to save the uploaded image.'));
                    } else {
                        $uploadedPath = $stored['path'];
                        $model->setManagedImageKey($stored['key']);
                    }
                }
                if (!$model->hasErrors() && $model->save(false)) {
                    Yii::$app->session->setFlash('success',
                        Yii::t('app', 'Vocabulary word #{id} was updated.', ['id' => $model->id]));
                    return $this->redirect(['update', 'id' => $model->id]);
                }
                if ($uploadedPath !== null && is_file($uploadedPath)) {
                    @unlink($uploadedPath);
                }
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * @param $key
     * @return \yii\console\Response|\yii\web\Response
     * @throws \yii\base\InvalidConfigException
     * @throws \yii\web\NotFoundHttpException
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
     * Deletes an existing Word model.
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
     * Finds the Word model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Word the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Word::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
