<?php

namespace frontend\controllers;

use DomainException;
use frontend\services\VocabBattleService;
use frontend\services\VocabBattleFriendService;
use frontend\helpers\VocabBattleI18n;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

class VocabBattleController extends Controller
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
                        'actions' => [
                            'index',
                            'token',
                            'review',
                            'review-answer',
                            'friends',
                            'friend-action',
                            'result',
                        ],
                        'allow'   => true,
                        'roles'   => ['@'],
                    ],
                    [
                        'actions' => ['internal-prepare', 'internal-finalize'],
                        'allow'   => true,
                        'roles'   => ['?', '@'],
                    ],
                ],
            ],
            'verbs'  => [
                'class'   => VerbFilter::class,
                'actions' => [
                    'token'             => ['POST'],
                    'internal-prepare'  => ['POST'],
                    'internal-finalize' => ['POST'],
                    'review-answer'     => ['POST'],
                    'friend-action'     => ['POST'],
                ],
            ],
        ];
    }

    /**
     * @param $action
     * @return bool
     * @throws \yii\web\BadRequestHttpException
     */
    public function beforeAction($action)
    {
        if (strpos($action->id, 'internal-') === 0) {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    /**
     * @return string
     * @throws \yii\web\ForbiddenHttpException
     */
    public function actionIndex()
    {
        if (!$this->enabled()) {
            throw new ForbiddenHttpException(Yii::t('app', 'Vocabulary Battle is currently unavailable.'));
        }
        return $this->render('index', array_merge(
            (new VocabBattleService())->getLobbyData((int)Yii::$app->user->id),
            [
                'realtimeUrl' => $this->realtimeUrl(),
                'clientMessages' => VocabBattleI18n::clientMessages(),
            ]
        ));
    }

    /**
     * @return string[]
     * @throws \yii\base\Exception
     * @throws \yii\web\ForbiddenHttpException
     */
    public function actionToken()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!$this->enabled()) {
            throw new ForbiddenHttpException('Vocabulary Battle is disabled.');
        }
        $user              = Yii::$app->user->identity;
        $profile           = (new VocabBattleService())->getLobbyData((int)$user->id)['profile'];
        $friendData        = (new VocabBattleFriendService())->getPageData((int)$user->id);
        $directOpponentIds = (new VocabBattleService())->getRecentOpponentIds((int)$user->id);
        $payload           = [
            'userId'            => (int)$user->id,
            'username'          => (string)$user->username,
            'avatar'            => (string)$user->avatar,
            'rating'            => (int)$profile->rating,
            'exp'               => time() + 60,
            'nonce'             => Yii::$app->security->generateRandomString(12),
            'friendIds'         => $friendData['friendIds'],
            'directOpponentIds' => array_values(array_unique(array_merge($friendData['friendIds'],
                $directOpponentIds))),
        ];
        $encoded           = $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_UNICODE));
        $signature         = $this->base64UrlEncode(hash_hmac('sha256', $encoded, $this->secret(), true));
        return ['token' => $encoded . '.' . $signature];
    }

    /**
     * @return array
     * @throws \Throwable
     * @throws \yii\web\BadRequestHttpException
     * @throws \yii\web\ForbiddenHttpException
     */
    public function actionInternalPrepare()
    {
        $this->authenticateInternalRequest();
        Yii::$app->response->format = Response::FORMAT_JSON;
        $body                       = $this->jsonBody();
        try {
            return [
                'success' => true,
                'data'    => (new VocabBattleService())->prepareMatch(
                    is_array($body['userIds'] ?? null) ? $body['userIds'] : [],
                    $body['level'] ?? '',
                    $body['mode'] ?? ''
                ),
            ];
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }
    }

    /**
     * @return array
     * @throws \Throwable
     * @throws \yii\web\BadRequestHttpException
     * @throws \yii\web\ForbiddenHttpException
     */
    public function actionInternalFinalize()
    {
        $this->authenticateInternalRequest();
        Yii::$app->response->format = Response::FORMAT_JSON;
        $body                       = $this->jsonBody();
        try {
            return [
                'success' => true,
                'data'    => (new VocabBattleService())->finalizeMatch(
                    $body['matchId'] ?? '',
                    is_array($body['answers'] ?? null) ? $body['answers'] : [],
                    $body['forfeitUserId'] ?? null,
                    !empty($body['cancelled'])
                ),
            ];
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }
    }

    /**
     * @return string
     */
    public function actionReview()
    {
        return $this->render('review', [
            'mistakes' => (new VocabBattleService())->getReviewQueue((int)Yii::$app->user->id),
        ]);
    }

    /**
     * @param $tab
     * @param $nickname
     * @return string
     */
    public function actionFriends($tab = 'friends', $nickname = '')
    {
        $service                = new VocabBattleFriendService();
        $data                   = $service->getPageData((int)Yii::$app->user->id);
        $data['activeTab']      = in_array($tab, ['friends', 'requests', 'add'], true) ? $tab : 'friends';
        $data['searchNickname'] = trim((string)$nickname);
        $data['searchResult']   = $data['activeTab'] === 'add' && $data['searchNickname'] !== ''
            ? $service->searchByNickname((int)Yii::$app->user->id, $data['searchNickname'])
            : null;
        $data['realtimeUrl'] = $this->realtimeUrl();
        $data['clientMessages'] = VocabBattleI18n::clientMessages();
        return $this->render('friends', $data);
    }

    /**
     * @return \yii\web\Response
     */
    public function actionFriendAction()
    {
        $action       = (string)Yii::$app->request->post('action');
        $targetUserId = Yii::$app->request->post('target_user_id');
        $relationId   = Yii::$app->request->post('relation_id');
        try {
            (new VocabBattleFriendService())->act(
                (int)Yii::$app->user->id,
                $action,
                $targetUserId === null ? null : (int)$targetUserId,
                $relationId === null ? null : (int)$relationId
            );
            Yii::$app->session->setFlash('success', Yii::t('app', 'Friend list updated.'));
        } catch (DomainException $exception) {
            Yii::$app->session->setFlash('error', $exception->getMessage());
        }
        return $this->redirect(Yii::$app->request->referrer ?: ['/vocab-battle/friends']);
    }

    /**
     * @param $id
     * @return string
     * @throws \yii\web\BadRequestHttpException
     */
    public function actionResult($id)
    {
        try {
            return $this->render('result', (new VocabBattleService())->getMatchResultForUser(
                (string)$id,
                (int)Yii::$app->user->id
            ));
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }
    }

    /**
     * @return array
     * @throws \yii\web\BadRequestHttpException
     */
    public function actionReviewAnswer()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $mistakeId                  = filter_var(Yii::$app->request->post('mistake_id'), FILTER_VALIDATE_INT);
        $selectedWordId             = filter_var(Yii::$app->request->post('selected_word_id'), FILTER_VALIDATE_INT);
        if (!$mistakeId || !$selectedWordId) {
            throw new BadRequestHttpException(Yii::t('app', 'Invalid review answer.'));
        }
        try {
            return [
                'success' => true,
                'correct' => (new VocabBattleService())->completeMistakeReview(
                    (int)Yii::$app->user->id,
                    $mistakeId,
                    $selectedWordId
                ),
            ];
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }
    }

    /**
     * @return void
     * @throws \yii\web\ForbiddenHttpException
     */
    private function authenticateInternalRequest()
    {
        $header   = (string)Yii::$app->request->headers->get('Authorization', '');
        $expected = 'Bearer ' . $this->secret();
        if (!hash_equals($expected, $header)) {
            throw new ForbiddenHttpException('Invalid internal credential.');
        }
    }

    /**
     * @return array
     * @throws \yii\web\BadRequestHttpException
     */
    private function jsonBody()
    {
        $decoded = json_decode((string)Yii::$app->request->getRawBody(), true);
        if (!is_array($decoded)) {
            throw new BadRequestHttpException('Invalid JSON body.');
        }
        return $decoded;
    }

    /**
     * @return bool
     */
    private function enabled()
    {
        return !empty(Yii::$app->params['vocabBattle']['enabled']);
    }

    /**
     * @return string
     */
    private function realtimeUrl()
    {
        $url = rtrim(trim((string)(Yii::$app->params['vocabBattle']['realtimeUrl'] ?? '')), '/');
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
            throw new \RuntimeException('VOCAB_BATTLE_REALTIME_URL must be configured with a valid HTTP(S) URL.');
        }
        return $url;
    }

    /**
     * @return string
     */
    private function secret()
    {
        $secret = (string)(Yii::$app->params['vocabBattle']['internalSecret'] ?? '');
        if (strlen($secret) < 16) {
            throw new \RuntimeException('VOCAB_BATTLE_INTERNAL_SECRET must contain at least 16 characters.');
        }
        return $secret;
    }

    /**
     * @param $value
     * @return string
     */
    private function base64UrlEncode($value)
    {
        return rtrim(strtr(base64_encode((string)$value), '+/', '-_'), '=');
    }
}
