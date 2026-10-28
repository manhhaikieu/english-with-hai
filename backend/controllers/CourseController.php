<?php

namespace backend\controllers;

use common\components\CourseImageStorage;
use common\models\Course;
use common\models\CourseInviteCode;
use common\models\Word;
use backend\models\CourseSearch;
use backend\models\AiCourseCreateForm;
use backend\models\CourseVocabularySearch;
use backend\services\VocabularySuggestionService;
use backend\services\WordSourceService;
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
                        'delete'              => ['POST'],
                        'image'               => ['GET', 'HEAD'],
                        'revoke-code'         => ['POST'],
                        'attach-word'         => ['POST'],
                        'detach-word'         => ['POST'],
                        'suggest-words'       => ['POST'],
                        'add-suggested-words' => ['POST'],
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
     * Creates an AI-assisted course shell and prepares the first review batch.
     */
    public function actionAiCreate()
    {
        $form = new AiCourseCreateForm();
        if ($this->request->isPost && $form->load($this->request->post()) && $form->validate()) {
            $topic = trim((string)$form->topic);
            $title = trim((string)$form->title);
            if ($title === '') {
                $title = Yii::t('app', 'Vocabulary: {topic}', ['topic' => $topic]);
            }
            $course = new Course([
                'title' => $title,
                'description' => Yii::t('app', '{level} vocabulary course about {topic}, with a target of {count} reviewed words.', [
                    'level' => $form->level,
                    'topic' => $topic,
                    'count' => Yii::$app->formatter->asInteger($form->word_count),
                ]),
                'access_mode' => Course::ACCESS_FREE,
                'generation_topic' => $topic,
                'target_level' => $form->level,
                'target_word_count' => (int)$form->word_count,
                'generation_source' => 'ai_assisted',
            ]);
            if ($course->save()) {
                try {
                    $batchSize = min(50, (int)$form->word_count);
                    $suggestions = (new VocabularySuggestionService())->suggest(
                        $course,
                        $topic,
                        $form->level,
                        $batchSize
                    );
                    Yii::$app->session->set($this->suggestionSessionKey($course->id), $suggestions);
                    Yii::$app->session->setFlash('success', Yii::t('app',
                        'AI-assisted course created. Review the first {count} suggested words before adding them.', [
                            'count' => count($suggestions['items']),
                        ]));
                } catch (\Throwable $exception) {
                    Yii::error($exception, __METHOD__);
                    Yii::$app->session->setFlash('warning', Yii::t('app',
                        'The course was created, but its first vocabulary batch could not be prepared. Generate suggestions from the course page.'));
                }
                return $this->redirect([
                    'view',
                    'id' => $course->id,
                    'source_tab' => 'suggestions',
                    '#' => 'available-words',
                ]);
            }
            foreach ($course->getErrors() as $attribute => $errors) {
                foreach ($errors as $error) {
                    $form->addError($attribute === 'title' ? 'title' : 'topic', $error);
                }
            }
        }

        return $this->render('ai-create', ['model' => $form]);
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
        $model            = $this->findModel($id);
        $vocabularySearch = new CourseVocabularySearch($model);
        $vocabularySearch->loadFilters($this->request->queryParams);

        return $this->render('view', [
            'model'             => $model,
            'query'             => $vocabularySearch->q,
            'availableQuery'    => $vocabularySearch->available_q,
            'wordProvider'      => $vocabularySearch->getCourseWordProvider(),
            'availableProvider' => $vocabularySearch->getAvailableWordProvider(),
            'suggestionSet'     => Yii::$app->session->get($this->suggestionSessionKey($model->id), [
                'items' => [],
                'meta'  => [],
            ]),
            'sourceTab'         => in_array($this->request->get('source_tab'), ['suggestions', 'library'], true)
                ? $this->request->get('source_tab')
                : 'suggestions',
        ]);
    }

    /**
     * @param $id
     * @return \yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionSuggestWords($id)
    {
        $course = $this->findModel($id);
        $topic  = trim((string)$this->request->post('topic', ''));
        $level  = strtoupper(trim((string)$this->request->post('level', 'A2')));
        $count  = max(5, min(50, (int)$this->request->post('count', 25)));

        try {
            $suggestions = (new VocabularySuggestionService())->suggest($course, $topic, $level, $count);
            Yii::$app->session->set($this->suggestionSessionKey($course->id), $suggestions);
            if (!$suggestions['items']) {
                Yii::$app->session->setFlash('warning',
                    Yii::t('app', 'No suitable vocabulary suggestions were found. Try a more specific topic.'));
            } elseif (!empty($suggestions['meta']['aiUsed'])) {
                Yii::$app->session->setFlash('success',
                    Yii::t('app', 'AI ranked {count} vocabulary suggestions for review.', [
                        'count' => count($suggestions['items']),
                    ]));
            } else {
                Yii::$app->session->setFlash('success', Yii::t('app',
                    'Prepared {count} vocabulary suggestions from verified sources. AI ranking is currently unavailable.',
                    [
                        'count' => count($suggestions['items']),
                    ]));
            }
        } catch (\Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->session->setFlash('error',
                Yii::t('app', 'Vocabulary suggestions are temporarily unavailable. Please try again.'));
        }

        return $this->redirect(['view', 'id' => $course->id, 'source_tab' => 'suggestions', '#' => 'available-words']);
    }

    /**
     * @param $id
     * @return \yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionAddSuggestedWords($id)
    {
        $course         = $this->findModel($id);
        $selected       = $this->request->post('suggestions', []);
        $suggestionSet  = Yii::$app->session->get($this->suggestionSessionKey($course->id), []);
        $items          = is_array($suggestionSet['items'] ?? null) ? $suggestionSet['items'] : [];
        $selected       = is_array($selected) ? array_slice(array_values(array_unique($selected)), 0, 50) : [];
        $selectedLookup = array_fill_keys($selected, true);

        if (!$selectedLookup || !$items) {
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Select at least one suggested word to add.'));
            return $this->redirect([
                'view',
                'id'         => $course->id,
                'source_tab' => 'suggestions',
                '#'          => 'available-words',
            ]);
        }

        $service           = new VocabularySuggestionService();
        $wordSourceService = new WordSourceService();
        $added             = 0;
        $skipped           = 0;
        $remaining         = [];
        $transaction       = Yii::$app->db->beginTransaction();
        try {
            foreach ($items as $suggestion) {
                $key = (string)($suggestion['key'] ?? '');
                if (!isset($selectedLookup[$key])) {
                    $remaining[] = $suggestion;
                    continue;
                }
                if (empty($suggestion['reviewable'])) {
                    $skipped++;
                    $remaining[] = $suggestion;
                    continue;
                }

                $word = !empty($suggestion['existingId']) ? Word::findOne((int)$suggestion['existingId']) : null;
                if ($word === null) {
                    $word = Word::find()
                                ->andWhere('LOWER([[word]]) = :word', [
                                    ':word' => mb_strtolower(trim((string)$suggestion['word']), 'UTF-8'),
                                ])
                                ->one();
                }
                if ($word === null) {
                    $suggestion   = $service->enrich($suggestion);
                    $definitionVi = trim((string)($suggestion['definitionVi'] ?? ''));
                    $definition   = $definitionVi !== ''
                        ? $definitionVi
                        : trim((string)($suggestion['definition'] ?? ''));
                    if ($definition === '') {
                        $skipped++;
                        $remaining[] = $suggestion;
                        continue;
                    }
                    $word = new Word([
                        'word'       => trim((string)$suggestion['word']),
                        'phonetic'   => mb_substr(trim((string)($suggestion['phonetic'] ?? '')), 0, 255, 'UTF-8'),
                        'definition' => $definition,
                        'audio'      => mb_substr(trim((string)($suggestion['audio'] ?? '')), 0, 255, 'UTF-8'),
                        'example'    => trim((string)($suggestion['example'] ?? '')) ?: null,
                    ]);
                    if (!$word->save()) {
                        $skipped++;
                        $remaining[] = $suggestion;
                        Yii::warning(['word' => $suggestion['word'], 'errors' => $word->getErrors()], __METHOD__);
                        continue;
                    }
                } else {
                    $service->repairWordFromSuggestion($word, $suggestion);
                }

                Yii::$app->db->createCommand()->upsert('{{%course_word}}', [
                    'course_id' => $course->id,
                    'word_id'   => $word->id,
                ])->execute();
                $wordSourceService->recordSuggestion($word, $suggestion, $suggestionSet['meta'] ?? []);
                $added++;
            }
            $transaction->commit();
        } catch (\Throwable $exception) {
            $transaction->rollBack();
            Yii::error($exception, __METHOD__);
            Yii::$app->session->setFlash('error', Yii::t('app', 'Unable to add the selected vocabulary words.'));
            return $this->redirect([
                'view',
                'id'         => $course->id,
                'source_tab' => 'suggestions',
                '#'          => 'available-words',
            ]);
        }

        $suggestionSet['items'] = $remaining;
        Yii::$app->session->set($this->suggestionSessionKey($course->id), $suggestionSet);
        Yii::$app->session->setFlash($added > 0 ? 'success' : 'warning', Yii::t('app',
            '{added} words added to the course; {skipped} skipped because required dictionary data was missing.', [
                'added'   => $added,
                'skipped' => $skipped,
            ]));
        return $this->redirect(['view', 'id' => $course->id, 'source_tab' => 'suggestions', '#' => 'available-words']);
    }

    /**
     * @param $courseId
     * @return string
     */
    private function suggestionSessionKey($courseId)
    {
        return 'course-vocabulary-suggestions-' . (int)$courseId . '-' . (int)Yii::$app->user->id;
    }

    /**
     * @param $id
     * @param $word_id
     * @return \yii\web\Response
     * @throws \yii\db\Exception
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionAttachWord($id, $word_id)
    {
        $course = $this->findModel($id);
        $word   = Word::findOne($word_id);
        if ($word === null) {
            throw new NotFoundHttpException('The requested word does not exist.');
        }

        Yii::$app->db->createCommand()->upsert('{{%course_word}}', [
            'course_id' => $course->id,
            'word_id'   => $word->id,
        ])->execute();
        Yii::$app->session->setFlash('success', Yii::t('app', 'Word added to the course.'));
        return $this->redirect([
            'view',
            'id'          => $course->id,
            'source_tab'  => 'library',
            'available_q' => trim((string)$this->request->post('available_q', '')),
            '#'           => 'available-words',
        ]);
    }

    /**
     * @param $id
     * @param $word_id
     * @return \yii\web\Response
     * @throws \yii\db\Exception
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionDetachWord($id, $word_id)
    {
        $course = $this->findModel($id);
        $word   = Word::findOne($word_id);
        if ($word === null) {
            throw new NotFoundHttpException('The requested word does not exist.');
        }

        Yii::$app->db->createCommand()->delete('{{%course_word}}', [
            'course_id' => $course->id,
            'word_id'   => $word->id,
        ])->execute();
        Yii::$app->session->setFlash('success', Yii::t('app', 'Word removed from the course.'));
        return $this->redirect([
            'view',
            'id' => $course->id,
            'q'  => trim((string)$this->request->post('q', '')),
            '#'  => 'course-words',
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
