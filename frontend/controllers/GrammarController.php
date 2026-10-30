<?php

namespace frontend\controllers;

use common\models\GrammarAttempt;
use common\models\User;
use DomainException;
use frontend\services\GrammarLearningService;
use RuntimeException;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class GrammarController extends Controller
{
    public $layout = 'site';

    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['index', 'set-scope'],
                        'allow'   => true,
                        'roles'   => ['?', '@'],
                    ],
                    [
                        'actions' => ['topic', 'lesson', 'save-progress', 'practice', 'submit', 'result'],
                        'allow'   => true,
                        'roles'   => ['@'],
                    ],
                ],
            ],
            'verbs'  => [
                'class'   => VerbFilter::class,
                'actions' => [
                    'save-progress' => ['POST'],
                    'submit'        => ['POST'],
                    'set-scope'     => ['POST'],
                ],
            ],
        ];
    }

    /**
     * @param $q
     * @param $group
     * @param $status
     * @return string
     * @throws \yii\web\BadRequestHttpException
     */
    public function actionIndex($q = '', $group = '', $status = '')
    {
        if ($status !== '' && !in_array($status, ['all', 'new', 'learning', 'review', 'mastered'], true)) {
            throw new BadRequestHttpException(Yii::t('app', 'Unsupported grammar status.'));
        }
        $userId = Yii::$app->user->isGuest ? null : (int)Yii::$app->user->id;
        return $this->render('index', (new GrammarLearningService())->getCatalog(
            $userId,
            (string)$q,
            (string)$group,
            (string)$status,
            $this->grammarScope()
        ));
    }

    /**
     * @return array|\yii\web\Response
     * @throws \yii\db\Exception
     * @throws \yii\web\BadRequestHttpException
     */
    public function actionSetScope()
    {
        $scope = (string)Yii::$app->request->post('scope', User::GRAMMAR_SCOPE_FULL);
        if (!in_array($scope, [User::GRAMMAR_SCOPE_CORE, User::GRAMMAR_SCOPE_FULL], true)) {
            throw new BadRequestHttpException(Yii::t('app', 'Unsupported grammar scope.'));
        }
        if (Yii::$app->user->isGuest) {
            Yii::$app->response->cookies->add(new \yii\web\Cookie([
                'name'     => 'grammar_tense_scope',
                'value'    => $scope,
                'expire'   => time() + 31536000,
                'httpOnly' => true,
                'sameSite' => \yii\web\Cookie::SAME_SITE_LAX,
            ]));
        } else {
            /** @var User $user */
            $user                      = Yii::$app->user->identity;
            $user->grammar_tense_scope = $scope;
            if (!$user->save(true, ['grammar_tense_scope'])) {
                throw new BadRequestHttpException(Yii::t('app', 'Unable to save grammar scope.'));
            }
        }
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['success' => true, 'scope' => $scope];
        }
        $route = ['/grammar/index'];
        foreach (['q', 'group', 'status'] as $key) {
            $value = trim((string)Yii::$app->request->post($key, ''));
            if ($value !== '') {
                $route[$key] = $value;
            }
        }
        return $this->redirect($route);
    }

    /**
     * @param $slug
     * @return string
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionTopic($slug)
    {
        try {
            return $this->render('topic',
                (new GrammarLearningService())->getTopic((int)Yii::$app->user->id, (string)$slug));
        } catch (DomainException $exception) {
            throw new NotFoundHttpException($exception->getMessage());
        }
    }

    /**
     * @param $id
     * @param $step
     * @return string
     * @throws \yii\web\BadRequestHttpException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionLesson($id, $step = null)
    {
        try {
            return $this->render('lesson', (new GrammarLearningService())->getLesson(
                (int)Yii::$app->user->id,
                $this->positiveId($id),
                $step === null ? null : max(0, min(5, (int)$step))
            ));
        } catch (DomainException $exception) {
            throw new NotFoundHttpException($exception->getMessage());
        }
    }

    /**
     * @return \yii\web\Response
     * @throws \Throwable
     * @throws \yii\web\BadRequestHttpException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionSaveProgress()
    {
        $lessonId = $this->positiveId(Yii::$app->request->post('lesson_id'));
        $step     = max(0, min(5, (int)Yii::$app->request->post('step', 0)));
        $complete = (string)Yii::$app->request->post('complete', '0') === '1';
        try {
            $progress = (new GrammarLearningService())->saveLessonStep((int)Yii::$app->user->id, $lessonId, $step,
                $complete);
        } catch (DomainException $exception) {
            throw new NotFoundHttpException($exception->getMessage());
        } catch (RuntimeException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }
        if ($complete) {
            return $this->redirect(['practice', 'slug' => $progress->lesson->topic->slug]);
        }
        return $this->redirect(['lesson', 'id' => $lessonId, 'step' => $step]);
    }

    /**
     * @param $slug
     * @param $mode
     * @param $retry_attempt_id
     * @return string
     * @throws \yii\base\Exception
     * @throws \yii\web\BadRequestHttpException
     */
    public function actionPractice($slug, $mode = GrammarAttempt::MODE_PRACTICE, $retry_attempt_id = null)
    {
        try {
            $retryAttemptId           = $retry_attempt_id === null ? null : $this->positiveId($retry_attempt_id);
            $data                     = (new GrammarLearningService())->getPractice(
                (int)Yii::$app->user->id,
                (string)$slug,
                (string)$mode,
                $retryAttemptId
            );
            $submissionToken          = Yii::$app->security->generateRandomString(24);
            $tokens                   = Yii::$app->session->get('grammarPracticeTokens', []);
            $tokens                   = array_filter($tokens, static function (array $payload) {
                return (int)($payload['expires_at'] ?? 0) >= time();
            });
            $tokens[$submissionToken] = [
                'topic_slug'   => (string)$slug,
                'mode'         => (string)$data['mode'],
                'question_ids' => array_map(static function ($question) {
                    return (int)$question->id;
                }, $data['questions']),
                'expires_at'   => time() + 1800,
            ];
            Yii::$app->session->set('grammarPracticeTokens', array_slice($tokens, -5, null, true));
            $data['submissionToken'] = $submissionToken;
            return $this->render('practice', $data);
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }
    }

    /**
     * @param $slug
     * @return \yii\web\Response
     * @throws \Throwable
     * @throws \yii\web\BadRequestHttpException
     */
    public function actionSubmit($slug)
    {
        $answers = Yii::$app->request->post('answers', []);
        if (!is_array($answers) || !$answers) {
            throw new BadRequestHttpException(Yii::t('app', 'Answer at least one grammar question.'));
        }
        $submissionToken = (string)Yii::$app->request->post('submission_token', '');
        $tokens          = Yii::$app->session->get('grammarPracticeTokens', []);
        $tokenPayload    = $tokens[$submissionToken] ?? null;
        if (!is_array($tokenPayload)
            || (int)($tokenPayload['expires_at'] ?? 0) < time()
            || (string)($tokenPayload['topic_slug'] ?? '') !== (string)$slug) {
            throw new BadRequestHttpException(Yii::t('app',
                'This grammar practice has expired. Please open it again.'));
        }
        try {
            $attempt = (new GrammarLearningService())->submitPractice(
                (int)Yii::$app->user->id,
                (string)$slug,
                $answers,
                (string)$tokenPayload['mode'],
                (int)Yii::$app->request->post('duration_seconds', 0),
                (array)$tokenPayload['question_ids']
            );
            unset($tokens[$submissionToken]);
            Yii::$app->session->set('grammarPracticeTokens', $tokens);
            return $this->redirect(['result', 'id' => $attempt->id]);
        } catch (DomainException|RuntimeException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }
    }

    /**
     * @param $id
     * @return string
     * @throws \yii\web\BadRequestHttpException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionResult($id)
    {
        try {
            return $this->render('result',
                (new GrammarLearningService())->getResultData((int)Yii::$app->user->id, $this->positiveId($id)));
        } catch (DomainException $exception) {
            throw new NotFoundHttpException($exception->getMessage());
        }
    }

    /**
     * @param $value
     * @return int
     * @throws \yii\web\BadRequestHttpException
     */
    private function positiveId($value): int
    {
        $value = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($value === false) {
            throw new BadRequestHttpException(Yii::t('app', 'Invalid ID.'));
        }
        return (int)$value;
    }

    /**
     * @return string
     */
    private function grammarScope(): string
    {
        if (!Yii::$app->user->isGuest) {
            $scope = (string)Yii::$app->user->identity->grammar_tense_scope;
            return in_array($scope, [User::GRAMMAR_SCOPE_CORE, User::GRAMMAR_SCOPE_FULL],
                true) ? $scope : User::GRAMMAR_SCOPE_FULL;
        }
        $scope = (string)Yii::$app->request->cookies->getValue('grammar_tense_scope', User::GRAMMAR_SCOPE_FULL);
        return in_array($scope, [User::GRAMMAR_SCOPE_CORE, User::GRAMMAR_SCOPE_FULL],
            true) ? $scope : User::GRAMMAR_SCOPE_FULL;
    }
}
