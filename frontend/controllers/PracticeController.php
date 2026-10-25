<?php

namespace frontend\controllers;

use common\models\SkillActivity;
use DomainException;
use frontend\models\form\ListeningAttemptForm;
use frontend\models\form\ListeningGenerationForm;
use frontend\models\form\ReadingAttemptForm;
use frontend\models\form\ReadingGenerationForm;
use frontend\models\form\SkillLevelPreferenceForm;
use frontend\models\form\SkillProgressForm;
use frontend\models\form\SpeakingAttemptForm;
use frontend\models\form\SpeakingGenerationForm;
use frontend\models\form\SpeakingTranscriptionForm;
use frontend\models\form\WritingAttemptForm;
use frontend\models\form\WritingGenerationForm;
use frontend\models\form\WritingHintForm;
use frontend\services\ListeningAudioService;
use frontend\services\ListeningPracticeService;
use frontend\services\LearnerDashboardService;
use frontend\services\ReadingPracticeService;
use frontend\services\SpeakingPracticeService;
use frontend\services\SkillPracticeService;
use frontend\services\WritingSkillPracticeService;
use Throwable;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

class PracticeController extends Controller
{
    public $layout = 'mochi_layout';

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => [
                            'index',
                            'skill',
                            'select-level',
                            'ajax-save-progress',
                            'ajax-evaluate-reading',
                            'generate-reading',
                            'ajax-listening-speech',
                            'audio',
                            'ajax-evaluate-listening',
                            'generate-listening',
                            'ajax-evaluate-writing',
                            'ajax-writing-hint',
                            'generate-writing',
                            'ajax-speaking-transcribe',
                            'ajax-evaluate-speaking',
                            'generate-speaking',
                            'speaking-audio',
                            'history',
                            'attempt',
                            'review-complete',
                        ],
                        'allow'   => true,
                        'roles'   => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class'   => VerbFilter::class,
                'actions' => [
                    'select-level'            => ['POST'],
                    'ajax-save-progress'      => ['POST'],
                    'ajax-evaluate-reading'   => ['POST'],
                    'generate-reading'        => ['POST'],
                    'ajax-listening-speech'   => ['POST'],
                    'audio'                   => ['GET'],
                    'ajax-evaluate-listening' => ['POST'],
                    'generate-listening'      => ['POST'],
                    'ajax-evaluate-writing'   => ['POST'],
                    'ajax-writing-hint'       => ['POST'],
                    'generate-writing'        => ['POST'],
                    'ajax-speaking-transcribe' => ['POST'],
                    'ajax-evaluate-speaking'   => ['POST'],
                    'generate-speaking'        => ['POST'],
                    'speaking-audio'            => ['GET'],
                    'history'                   => ['GET'],
                    'attempt'                   => ['GET'],
                    'review-complete'           => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Saves the selected level before opening the requested skill.
     *
     * @return Response
     * @throws BadRequestHttpException
     */
    public function actionSelectLevel()
    {
        $model = new SkillLevelPreferenceForm();
        $model->load(Yii::$app->request->post());
        if (!$model->validate()) {
            throw new BadRequestHttpException($model->getFirstErrorMessage());
        }

        try {
            (new SkillPracticeService())->savePreferredLevel(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (string)$model->skill,
                (string)$model->level
            );
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }

        return $this->redirect([
            '/practice/skill',
            'course_id' => (int)$model->course_id,
            'skill'     => (string)$model->skill,
            'level'     => (string)$model->level,
        ]);
    }

    /**
     * @param int|null $course_id
     * @return string
     * @throws BadRequestHttpException
     */
    public function actionIndex($course_id = null)
    {
        $courseId = $course_id === null
            ? null
            : $this->validateId($course_id, Yii::t('app', 'Invalid course ID.'));

        try {
            $data = (new SkillPracticeService())->getDashboardData(
                (int)Yii::$app->user->id,
                $courseId
            );
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }

        $personalizationService = new LearnerDashboardService();
        if ($data['selectedCourse'] === null) {
            $data['personalization'] = $personalizationService->getEmptyDashboardData();
        } else {
            try {
                $data['personalization'] = $personalizationService->getDashboardData(
                    (int)Yii::$app->user->id,
                    (int)$data['selectedCourse']->id
                );
            } catch (Throwable $exception) {
                Yii::error($exception, __METHOD__);
                $data['personalization'] = $personalizationService->getEmptyDashboardData(
                    $data['selectedCourse'],
                    Yii::t('app', 'Your learning insights are temporarily unavailable. You can still continue practicing.')
                );
            }
        }

        return $this->render('index', $data);
    }

    /**
     * @param $course_id
     * @param $skill
     * @param $level
     * @return string|\yii\web\Response
     * @throws \yii\web\BadRequestHttpException
     */
    public function actionHistory($course_id = null, $skill = null, $level = null)
    {
        $service  = new SkillPracticeService();
        $courseId = $course_id === null
            ? $service->findDefaultCourseId((int)Yii::$app->user->id)
            : $this->validateId($course_id, Yii::t('app', 'Invalid course ID.'));
        if ($courseId === null) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'Choose a course before viewing practice history.'));
            return $this->redirect(['/course/index']);
        }

        try {
            $data = (new LearnerDashboardService())->getHistoryData(
                (int)Yii::$app->user->id,
                $courseId,
                $skill,
                $level
            );
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }

        if (Yii::$app->request->isAjax) {
            return $this->renderPartial('_history_results', [
                'course'       => $data['course'],
                'dataProvider' => $data['dataProvider'],
            ]);
        }

        return $this->render('history', $data);
    }

    /**
     * @param $id
     * @return string
     * @throws \yii\web\BadRequestHttpException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionAttempt($id)
    {
        $attemptId = $this->validateId($id, Yii::t('app', 'Invalid practice attempt.'));
        try {
            $data = (new LearnerDashboardService())->getAttemptDetail(
                (int)Yii::$app->user->id,
                $attemptId
            );
        } catch (DomainException $exception) {
            throw new NotFoundHttpException($exception->getMessage());
        }
        return $this->render('attempt', $data);
    }

    /**
     * @return array|\yii\web\Response
     * @throws \yii\web\BadRequestHttpException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionReviewComplete()
    {
        $isAjax = Yii::$app->request->isAjax;
        if ($isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
        }

        try {
            $reviewItemId = $this->validateId(
                Yii::$app->request->post('id'),
                Yii::t('app', 'Invalid review item.')
            );
            $item = (new LearnerDashboardService())->completeReviewItem(
                (int)Yii::$app->user->id,
                $reviewItemId
            );
        } catch (BadRequestHttpException $exception) {
            if (!$isAjax) {
                throw $exception;
            }
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => $exception->getMessage()];
        } catch (DomainException $exception) {
            if ($isAjax) {
                Yii::$app->response->statusCode = 404;
                return ['success' => false, 'message' => $exception->getMessage()];
            }
            throw new NotFoundHttpException($exception->getMessage());
        } catch (Throwable $exception) {
            if (!$isAjax) {
                throw $exception;
            }
            Yii::error($exception, __METHOD__);
            Yii::$app->response->statusCode = 500;
            return [
                'success' => false,
                'message' => Yii::t('app', 'Unable to update the review queue.'),
            ];
        }

        $message = Yii::t('app', 'Review item completed. It will return when it is due again.');
        if ($isAjax) {
            return [
                'success' => true,
                'id' => (int)$item->id,
                'message' => $message,
            ];
        }

        Yii::$app->session->setFlash('success', $message);
        return $this->redirect([
            '/site/index',
            'course_id' => (int)$item->course_id,
            'level' => (string)$item->level,
        ]);
    }

    /**
     * @param string $skill
     * @param int|null $course_id
     * @param string $level
     * @param int|null $activity_id
     * @param string|null $topic
     * @return string|Response
     * @throws BadRequestHttpException
     */
    public function actionSkill(
        $skill,
        $course_id   = null,
        $level       = 'A1',
        $activity_id = null,
        $topic       = null
    ) {
        $service = new SkillPracticeService();
        $userId  = (int)Yii::$app->user->id;

        if ($course_id === null) {
            $defaultCourseId = $service->findDefaultCourseId($userId);
            if ($defaultCourseId === null) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Choose a course before starting skill practice.'));
                return $this->redirect(['/course/index']);
            }

            return $this->redirect([
                '/practice/skill',
                'skill'     => $skill,
                'course_id' => $defaultCourseId,
                'level'     => $level,
            ]);
        }

        $courseId   = $this->validateId($course_id, Yii::t('app', 'Invalid course ID.'));
        $activityId = $activity_id === null
            ? null
            : $this->validateId($activity_id, Yii::t('app', 'Invalid practice activity.'));
        $topic      = trim((string)$topic);
        if (mb_strlen($topic, 'UTF-8') > SkillActivity::TOPIC_MAX_LENGTH) {
            throw new BadRequestHttpException(Yii::t('app', 'Invalid practice topic.'));
        }

        try {
            $data = $service->getSkillData(
                $userId,
                $courseId,
                (string)$skill,
                strtoupper((string)$level),
                $activityId,
                $topic
            );
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }

        if ((string)$skill === SkillActivity::SKILL_READING) {
            $data['readingAttemptModel']    = new ReadingAttemptForm([
                'course_id'   => $courseId,
                'activity_id' => $data['activity'] === null ? null : (int)$data['activity']->id,
            ]);
            $data['readingGenerationModel'] = new ReadingGenerationForm([
                'course_id' => $courseId,
                'level'     => strtoupper((string)$level),
            ]);
        } elseif ((string)$skill === SkillActivity::SKILL_LISTENING) {
            $data['listeningAttemptModel']    = new ListeningAttemptForm([
                'course_id'     => $courseId,
                'activity_id'   => $data['activity'] === null ? null : (int)$data['activity']->id,
                'playback_rate' => 1.0,
            ]);
            $data['listeningGenerationModel'] = new ListeningGenerationForm([
                'course_id' => $courseId,
                'level'     => strtoupper((string)$level),
            ]);
        } elseif ((string)$skill === SkillActivity::SKILL_WRITING) {
            $data['writingAttemptModel'] = new WritingAttemptForm([
                'course_id'   => $courseId,
                'activity_id' => $data['activity'] === null ? null : (int)$data['activity']->id,
            ]);
            $data['writingGenerationModel'] = new WritingGenerationForm([
                'course_id' => $courseId,
                'level'     => strtoupper((string)$level),
            ]);
        } elseif ((string)$skill === SkillActivity::SKILL_SPEAKING) {
            $targetSeconds = (int)($data['activityView']['targetSeconds'] ?? 30);
            $data['speakingAttemptModel'] = new SpeakingAttemptForm([
                'course_id' => $courseId,
                'activity_id' => $data['activity'] === null ? null : (int)$data['activity']->id,
                'recording_duration_seconds' => max(1, $targetSeconds),
            ]);
            $data['speakingGenerationModel'] = new SpeakingGenerationForm([
                'course_id' => $courseId,
                'level' => strtoupper((string)$level),
            ]);
        }

        return $this->render('skill', $data);
    }

    /**
     * @return array
     */
    public function actionAjaxSaveProgress()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = new SkillProgressForm();
        $model->load(Yii::$app->request->post());

        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            return [
                'result'  => false,
                'message' => $model->getFirstErrorMessage(),
            ];
        }

        try {
            (new SkillPracticeService())->savePosition(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (string)$model->skill,
                (int)$model->activity_id
            );
        } catch (DomainException $exception) {
            Yii::$app->response->statusCode = 422;
            return [
                'result'  => false,
                'message' => $exception->getMessage(),
            ];
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->response->statusCode = 500;
            return [
                'result'  => false,
                'message' => Yii::t('app', 'Unable to save skill progress. Please try again.'),
            ];
        }

        return ['result' => true];
    }

    /**
     * Scores one reading submission and persists its attempt and progress.
     *
     * @return array
     */
    public function actionAjaxEvaluateReading()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = new ReadingAttemptForm();
        $model->load(Yii::$app->request->post());

        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            return [
                'result'  => false,
                'message' => $model->getFirstErrorMessage(),
            ];
        }

        try {
            $evaluation = (new ReadingPracticeService())->evaluate(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (int)$model->activity_id,
                (array)$model->answers,
                (int)$model->duration_seconds
            );
        } catch (DomainException $exception) {
            Yii::$app->response->statusCode = 422;
            return [
                'result'  => false,
                'message' => $exception->getMessage(),
            ];
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->response->statusCode = 500;
            return [
                'result'  => false,
                'message' => Yii::t('app', 'Unable to evaluate the reading activity. Please try again.'),
            ];
        }

        return [
            'result'     => true,
            'evaluation' => $evaluation,
            'html'       => $this->renderPartial('_reading_result', [
                'result' => $evaluation,
            ]),
        ];
    }

    /**
     * Generates and caches a new reading activity for a requested topic.
     *
     * @return Response
     * @throws BadRequestHttpException
     */
    public function actionGenerateReading()
    {
        $model = new ReadingGenerationForm();
        $model->load(Yii::$app->request->post());
        if (!$model->validate()) {
            throw new BadRequestHttpException($model->getFirstErrorMessage());
        }

        try {
            $activity = (new ReadingPracticeService())->generateActivity(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (string)$model->level,
                (string)$model->topic
            );
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'Unable to generate a reading activity right now. Please try again.')
            );
            return $this->redirect([
                '/practice/skill',
                'course_id' => (int)$model->course_id,
                'skill'     => SkillActivity::SKILL_READING,
                'level'     => (string)$model->level,
            ]);
        }

        Yii::$app->session->setFlash('success', Yii::t('app', 'A new reading activity is ready.'));
        return $this->redirect([
            '/practice/skill',
            'course_id'   => (int)$model->course_id,
            'skill'       => SkillActivity::SKILL_READING,
            'level'       => (string)$model->level,
            'activity_id' => (int)$activity->id,
        ]);
    }

    /**
     * Returns the authenticated listening payload when playback starts.
     *
     * @return array
     */
    public function actionAjaxListeningSpeech()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $courseId   = Yii::$app->request->post('course_id');
        $activityId = Yii::$app->request->post('activity_id');
        $speechRate = Yii::$app->request->post('playback_rate', 1.0);

        try {
            $courseId   = $this->validateId($courseId, Yii::t('app', 'Invalid course ID.'));
            $activityId = $this->validateId($activityId, Yii::t('app', 'Invalid practice activity.'));
            $audio      = (new ListeningAudioService())->prepareAudio(
                (int)Yii::$app->user->id,
                $courseId,
                $activityId,
                $speechRate
            );
            $payload = [
                'audioUrl' => Url::to([
                    '/practice/audio',
                    'audio_id'    => (int)$audio->id,
                    'course_id'   => $courseId,
                    'activity_id' => $activityId,
                ]),
                'mimeType'   => (string)$audio->mime_type,
                'model'      => (string)$audio->model,
                'voice'      => (string)$audio->voice,
                'speechRate' => (float)$audio->speech_rate,
            ];
        } catch (BadRequestHttpException $exception) {
            Yii::$app->response->statusCode = 422;
            return ['result' => false, 'message' => $exception->getMessage()];
        } catch (DomainException $exception) {
            Yii::$app->response->statusCode = 422;
            return ['result' => false, 'message' => $exception->getMessage()];
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->response->statusCode = 500;
            return [
                'result'  => false,
                'message' => Yii::t('app', 'Unable to load the listening audio. Please try again.'),
            ];
        }

        return [
            'result'  => true,
            'payload' => $payload,
        ];
    }

    /**
     * Streams one authorized private audio cache file with HTTP Range support.
     *
     * @param mixed $audio_id
     * @param mixed $course_id
     * @param mixed $activity_id
     * @return Response
     * @throws BadRequestHttpException
     * @throws NotFoundHttpException
     */
    public function actionAudio($audio_id, $course_id, $activity_id)
    {
        $audioId    = $this->validateId($audio_id, Yii::t('app', 'Invalid listening audio.'));
        $courseId   = $this->validateId($course_id, Yii::t('app', 'Invalid course ID.'));
        $activityId = $this->validateId($activity_id, Yii::t('app', 'Invalid practice activity.'));

        try {
            $resolved = (new ListeningAudioService())->resolveAudio(
                (int)Yii::$app->user->id,
                $courseId,
                $activityId,
                $audioId
            );
        } catch (DomainException $exception) {
            throw new NotFoundHttpException($exception->getMessage());
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            throw new NotFoundHttpException(Yii::t('app', 'The listening audio was not found.'));
        }

        $audio = $resolved['audio'];
        Yii::$app->response->headers->set('Cache-Control', 'private, max-age=86400');
        Yii::$app->response->headers->set('ETag', '"' . $audio->content_hash . '"');

        return Yii::$app->response->sendFile(
            $resolved['path'],
            basename((string)$audio->file_path),
            [
                'mimeType' => (string)$audio->mime_type,
                'inline'   => true,
            ]
        );
    }

    /**
     * Scores one listening submission and persists its attempt and progress.
     *
     * @return array
     */
    public function actionAjaxEvaluateListening()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = new ListeningAttemptForm();
        $model->load(Yii::$app->request->post());

        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            return [
                'result'  => false,
                'message' => $model->getFirstErrorMessage(),
            ];
        }

        try {
            $evaluation = (new ListeningPracticeService())->evaluate(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (int)$model->activity_id,
                (array)$model->answers,
                (string)$model->dictation,
                (int)$model->play_count,
                (float)$model->playback_rate,
                (int)$model->duration_seconds
            );
        } catch (DomainException $exception) {
            Yii::$app->response->statusCode = 422;
            return [
                'result'  => false,
                'message' => $exception->getMessage(),
            ];
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->response->statusCode = 500;
            return [
                'result'  => false,
                'message' => Yii::t('app', 'Unable to evaluate the listening activity. Please try again.'),
            ];
        }

        return [
            'result'     => true,
            'evaluation' => $evaluation,
            'html'       => $this->renderPartial('_listening_result', [
                'result' => $evaluation,
            ]),
        ];
    }

    /**
     * Generates and caches a new listening activity for a requested topic.
     *
     * @return Response
     * @throws BadRequestHttpException
     */
    public function actionGenerateListening()
    {
        $model = new ListeningGenerationForm();
        $model->load(Yii::$app->request->post());
        if (!$model->validate()) {
            throw new BadRequestHttpException($model->getFirstErrorMessage());
        }

        try {
            $activity = (new ListeningPracticeService())->generateActivity(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (string)$model->level,
                (string)$model->topic
            );
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'Unable to generate a listening activity right now. Please try again.')
            );
            return $this->redirect([
                '/practice/skill',
                'course_id' => (int)$model->course_id,
                'skill'     => SkillActivity::SKILL_LISTENING,
                'level'     => (string)$model->level,
            ]);
        }

        Yii::$app->session->setFlash('success', Yii::t('app', 'A new listening activity is ready.'));
        return $this->redirect([
            '/practice/skill',
            'course_id'   => (int)$model->course_id,
            'skill'       => SkillActivity::SKILL_LISTENING,
            'level'       => (string)$model->level,
            'activity_id' => (int)$activity->id,
        ]);
    }

    /**
     * Scores and stores one unified Writing submission.
     *
     * @return array
     */
    public function actionAjaxEvaluateWriting()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = new WritingAttemptForm();
        $model->load(Yii::$app->request->post());
        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            return ['result' => false, 'message' => $model->getFirstErrorMessage()];
        }

        try {
            $evaluation = (new WritingSkillPracticeService())->evaluate(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (int)$model->activity_id,
                (string)$model->answer,
                (int)$model->duration_seconds
            );
        } catch (DomainException $exception) {
            Yii::$app->response->statusCode = 422;
            return ['result' => false, 'message' => $exception->getMessage()];
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->response->statusCode = 500;
            return [
                'result' => false,
                'message' => Yii::t('app', 'Unable to evaluate the writing activity. Please try again.'),
            ];
        }

        return [
            'result' => true,
            'evaluation' => $evaluation,
            'view' => $this->renderPartial('_writing_result', [
                'result' => $evaluation,
            ]),
        ];
    }

    /**
     * Returns one progressive hint without exposing the complete reference answer.
     *
     * @return array
     */
    public function actionAjaxWritingHint()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = new WritingHintForm();
        $model->load(Yii::$app->request->post());
        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            return ['result' => false, 'message' => $model->getFirstErrorMessage()];
        }

        try {
            $hint = (new WritingSkillPracticeService())->getHint(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (int)$model->activity_id,
                (int)$model->hint_level,
                (string)$model->draft
            );
        } catch (DomainException $exception) {
            Yii::$app->response->statusCode = 422;
            return ['result' => false, 'message' => $exception->getMessage()];
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->response->statusCode = 500;
            return ['result' => false, 'message' => Yii::t('app', 'Unable to load a writing hint right now.')];
        }

        return ['result' => true, 'hint' => $hint];
    }

    /**
     * Generates a sentence or paragraph Writing activity.
     *
     * @return Response
     * @throws BadRequestHttpException
     */
    public function actionGenerateWriting()
    {
        $model = new WritingGenerationForm();
        $model->load(Yii::$app->request->post());
        if (!$model->validate()) {
            throw new BadRequestHttpException($model->getFirstErrorMessage());
        }

        try {
            $activity = (new WritingSkillPracticeService())->generateActivity(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (string)$model->level,
                (string)$model->topic,
                (string)$model->activity_type
            );
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->session->setFlash('error', Yii::t('app', 'Unable to generate a writing activity right now. Please try again.'));
            return $this->redirect([
                '/practice/skill',
                'course_id' => (int)$model->course_id,
                'skill' => SkillActivity::SKILL_WRITING,
                'level' => (string)$model->level,
            ]);
        }

        Yii::$app->session->setFlash('success', Yii::t('app', 'A new writing activity is ready.'));
        return $this->redirect([
            '/practice/skill',
            'course_id' => (int)$model->course_id,
            'skill' => SkillActivity::SKILL_WRITING,
            'level' => (string)$model->level,
            'activity_id' => (int)$activity->id,
        ]);
    }

    /**
     * Transcribes one consented upload without persisting its temporary audio file.
     *
     * @return array
     */
    public function actionAjaxSpeakingTranscribe()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = new SpeakingTranscriptionForm();
        $model->load(Yii::$app->request->post());
        $model->audio = UploadedFile::getInstanceByName('audio');
        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            return ['result' => false, 'message' => $model->getFirstErrorMessage()];
        }

        try {
            $transcription = (new SpeakingPracticeService())->transcribe(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (int)$model->activity_id,
                $model->audio,
                $model->getDetectedMimeType(),
                (float)$model->recording_duration_seconds
            );
        } catch (DomainException $exception) {
            Yii::$app->response->statusCode = 422;
            return ['result' => false, 'message' => $exception->getMessage()];
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->response->statusCode = 500;
            return ['result' => false, 'message' => Yii::t('app', 'Unable to process the recording. Please type the transcript manually.')];
        }

        return [
            'result' => true,
            'transcriptionAvailable' => (bool)$transcription['available'],
            'transcript' => (string)$transcription['transcript'],
            'message' => $transcription['available']
                ? Yii::t('app', 'Transcript ready. Review and confirm it before evaluation.')
                : Yii::t('app', 'Automatic transcription is unavailable. You can type or correct the transcript manually.'),
        ];
    }

    /**
     * Evaluates and stores one confirmed Speaking transcript.
     *
     * @return array
     */
    public function actionAjaxEvaluateSpeaking()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = new SpeakingAttemptForm();
        $model->load(Yii::$app->request->post());
        $model->recording_audio = UploadedFile::getInstanceByName('recording_audio');
        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            return ['result' => false, 'message' => $model->getFirstErrorMessage()];
        }

        try {
            $evaluation = (new SpeakingPracticeService())->evaluate(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (int)$model->activity_id,
                (string)$model->transcript,
                (float)$model->recording_duration_seconds,
                (int)$model->duration_seconds,
                (string)$model->recording_source,
                (bool)$model->retain_audio,
                $model->recording_audio
            );
        } catch (DomainException $exception) {
            Yii::$app->response->statusCode = 422;
            return ['result' => false, 'message' => $exception->getMessage()];
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->response->statusCode = 500;
            return ['result' => false, 'message' => Yii::t('app', 'Unable to save the speaking attempt. Please try again.')];
        }

        return [
            'result' => true,
            'evaluation' => $evaluation,
            'html' => $this->renderPartial('_speaking_result', [
                'result' => $evaluation,
                'courseId' => (int)$model->course_id,
                'activityId' => (int)$model->activity_id,
            ]),
        ];
    }

    /**
     * Generates a new Speaking activity.
     *
     * @return Response
     * @throws BadRequestHttpException
     */
    public function actionGenerateSpeaking()
    {
        $model = new SpeakingGenerationForm();
        $model->load(Yii::$app->request->post());
        if (!$model->validate()) {
            throw new BadRequestHttpException($model->getFirstErrorMessage());
        }
        try {
            $activity = (new SpeakingPracticeService())->generateActivity(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (string)$model->level,
                (string)$model->topic,
                (string)$model->activity_type
            );
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->session->setFlash('error', Yii::t('app', 'Unable to generate a speaking activity right now. Please try again.'));
            return $this->redirect([
                '/practice/skill',
                'course_id' => (int)$model->course_id,
                'skill' => SkillActivity::SKILL_SPEAKING,
                'level' => (string)$model->level,
            ]);
        }
        Yii::$app->session->setFlash('success', Yii::t('app', 'A new speaking activity is ready.'));
        return $this->redirect([
            '/practice/skill',
            'course_id' => (int)$model->course_id,
            'skill' => SkillActivity::SKILL_SPEAKING,
            'level' => (string)$model->level,
            'activity_id' => (int)$activity->id,
        ]);
    }

    /**
     * Streams a private retained recording after ownership checks.
     *
     * @return Response
     * @throws BadRequestHttpException
     * @throws NotFoundHttpException
     */
    public function actionSpeakingAudio($audio_id, $course_id, $activity_id)
    {
        $audioId = $this->validateId($audio_id, Yii::t('app', 'Invalid speaking recording.'));
        $courseId = $this->validateId($course_id, Yii::t('app', 'Invalid course ID.'));
        $activityId = $this->validateId($activity_id, Yii::t('app', 'Invalid practice activity.'));
        try {
            $resolved = (new SpeakingPracticeService())->resolveAudio(
                (int)Yii::$app->user->id,
                $courseId,
                $activityId,
                $audioId
            );
        } catch (Throwable $exception) {
            throw new NotFoundHttpException(Yii::t('app', 'Speaking recording not found.'));
        }
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        return Yii::$app->response->sendFile(
            $resolved['path'],
            'speaking-recording-' . $audioId,
            ['mimeType' => (string)$resolved['audio']->mime_type, 'inline' => true]
        );
    }

    /**
     * @param mixed $value
     * @param string $message
     * @return int
     * @throws BadRequestHttpException
     */
    private function validateId($value, $message)
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new BadRequestHttpException($message);
        }

        return (int)$id;
    }
}
