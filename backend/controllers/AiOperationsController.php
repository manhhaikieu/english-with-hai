<?php

namespace backend\controllers;

use backend\services\AiOperationsService;
use common\models\AiModelChangeLog;
use common\models\AiModelSetting;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;
use yii\web\Controller;

class AiOperationsController extends Controller
{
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
                        'allow'         => true,
                        'roles'         => ['@'],
                        'matchCallback' => static function () {
                            return Yii::$app->user->identity->isAdmin();
                        },
                    ],
                ],
            ],
            'verbs'  => [
                'class'   => VerbFilter::class,
                'actions' => ['update-models' => ['post'], 'test-connection' => ['post']],
            ],
        ];
    }

    /**
     * @param $days
     * @return string
     */
    public function actionIndex($days = 30)
    {
        return $this->render('index', [
            'data' => (new AiOperationsService())->getData($days),
        ]);
    }

    /**
     * @return \yii\web\Response
     * @throws \yii\web\BadRequestHttpException
     */
    public function actionUpdateModels()
    {
        $service      = new AiOperationsService();
        $capabilities = $service->getCapabilities(true);
        if (empty($capabilities['available'])) {
            throw new BadRequestHttpException(Yii::t('app', 'The AI service is unavailable; models were not changed.'));
        }
        $requested = [
            AiModelSetting::TEXT_MODEL => trim((string)$this->request->post('text_model')),
            AiModelSetting::TTS_MODEL  => trim((string)$this->request->post('tts_model')),
        ];
        $allowed   = [
            AiModelSetting::TEXT_MODEL => $capabilities['text_models'] ?? [],
            AiModelSetting::TTS_MODEL  => $capabilities['tts_models'] ?? [],
        ];
        foreach ($requested as $key => $model) {
            if ($model === '' || !in_array($model, $allowed[$key], true)) {
                throw new BadRequestHttpException(Yii::t('app', 'The selected AI model is not allowed.'));
            }
        }
        $budget = filter_var($this->request->post('daily_token_budget', 0), FILTER_VALIDATE_INT);
        if ($budget === false || $budget < 0 || $budget > 1000000000) {
            throw new BadRequestHttpException(Yii::t('app', 'The daily token budget is invalid.'));
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            foreach ($requested as $key => $model) {
                $previous = (string)AiModelSetting::getValue($key, '');
                if (!AiModelSetting::setValue($key, $model, Yii::$app->user->id)) {
                    throw new \RuntimeException('Unable to save AI model setting.');
                }
                if ($previous !== $model) {
                    $change = new AiModelChangeLog([
                        'admin_id'       => Yii::$app->user->id,
                        'model_type'     => $key === AiModelSetting::TTS_MODEL ? 'tts' : 'text',
                        'previous_model' => $previous ?: null,
                        'selected_model' => $model,
                        'created_at'     => time(),
                    ]);
                    if (!$change->save()) {
                        throw new \RuntimeException('Unable to audit AI model change.');
                    }
                }
            }
            if (!AiModelSetting::setValue(AiModelSetting::DAILY_TOKEN_BUDGET, (string)$budget, Yii::$app->user->id)) {
                throw new \RuntimeException('Unable to save token budget.');
            }
            $transaction->commit();
            Yii::$app->session->setFlash('success', Yii::t('app', 'AI models and token budget were updated.'));
        } catch (\Throwable $exception) {
            $transaction->rollBack();
            Yii::error($exception, __METHOD__);
            Yii::$app->session->setFlash('error', Yii::t('app', 'AI settings could not be updated.'));
        }
        return $this->redirect(['index']);
    }

    /**
     * @return \yii\web\Response
     */
    public function actionTestConnection()
    {
        $capabilities = (new AiOperationsService())->getCapabilities(true);
        Yii::$app->session->setFlash(
            !empty($capabilities['available']) ? 'success' : 'error',
            !empty($capabilities['available'])
                ? Yii::t('app', 'AI connection succeeded.')
                : Yii::t('app', 'AI connection failed.')
        );
        return $this->redirect(['index']);
    }
}
