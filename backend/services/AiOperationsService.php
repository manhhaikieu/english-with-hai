<?php

namespace backend\services;

use common\components\AiApiClient;
use common\models\AiModelSetting;
use Throwable;
use Yii;
use yii\base\Component;
use yii\db\Query;

class AiOperationsService extends Component
{
    /** @var \yii\db\Connection|null */
    public $db;

    /** @var AiApiClient|null */
    public $aiApi;

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();
        $this->db    = $this->db ?: Yii::$app->db;
        $this->aiApi = $this->aiApi ?: Yii::$app->get('aiApi');
    }

    /**
     * @return array{days: int, summary: array, byDay: array, byModel: array, byEndpoint: array, recent: array, capabilities: array|bool[], settings: array{textModel: mixed, ttsModel: mixed, dailyTokenBudget: mixed}, budget: array{limit: mixed, used: int|mixed, percent: int|mixed}}
     */
    public function getData($days = 30)
    {
        $days         = in_array((int)$days, [7, 30, 90], true) ? (int)$days : 30;
        $start        = strtotime(date('Y-m-d 00:00:00', time() - ($days - 1) * 86400));
        $rows         = (new Query())
            ->from('{{%ai_usage_log}}')
            ->where(['>=', 'created_at', $start])
            ->andWhere(['in', 'skill', ['reading', 'listening', 'writing', 'speaking', 'vocabulary']])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all($this->db);
        $capabilities = $this->getCapabilities();
        $summary      = [
            'requests'       => count($rows),
            'success'        => 0,
            'errors'         => 0,
            'quota'          => 0,
            'inputTokens'    => 0,
            'outputTokens'   => 0,
            'thinkingTokens' => 0,
            'cachedTokens'   => 0,
            'totalTokens'    => 0,
            'latencyTotal'   => 0,
            'latencyCount'   => 0,
        ];
        $byDay        = [];
        for ($offset = 0; $offset < $days; $offset++) {
            $timestamp   = $start + $offset * 86400;
            $key         = date('Y-m-d', $timestamp);
            $byDay[$key] = ['date'     => $key,
                            'label'    => date('d/m', $timestamp),
                            'requests' => 0,
                            'tokens'   => 0,
                            'errors'   => 0,
            ];
        }
        $byModel    = [];
        $byEndpoint = [];
        foreach ($rows as $row) {
            $status = (string)$row['status'];
            if ($status === 'success') {
                $summary['success']++;
            } else {
                $summary['errors']++;
                if ($status === 'quota' || (int)$row['http_status'] === 429) {
                    $summary['quota']++;
                }
            }
            foreach (['inputTokens'    => 'input_tokens',
                      'outputTokens'   => 'output_tokens',
                      'thinkingTokens' => 'thinking_tokens',
                      'cachedTokens'   => 'cached_tokens',
                      'totalTokens'    => 'total_tokens',
                     ] as $target => $source) {
                $summary[$target] += (int)($row[$source] ?? 0);
            }
            if ($row['latency_ms'] !== null) {
                $summary['latencyTotal'] += (int)$row['latency_ms'];
                $summary['latencyCount']++;
            }
            $date = date('Y-m-d', (int)$row['created_at']);
            if (isset($byDay[$date])) {
                $byDay[$date]['requests']++;
                $byDay[$date]['tokens'] += (int)($row['total_tokens'] ?? 0);
                $byDay[$date]['errors'] += $status === 'success' ? 0 : 1;
            }
            $model = (string)($row['model'] ?: Yii::t('app', 'Unknown model'));
            if (!isset($byModel[$model])) {
                $byModel[$model] = ['model' => $model, 'requests' => 0, 'tokens' => 0, 'errors' => 0];
            }
            $byModel[$model]['requests']++;
            $byModel[$model]['tokens'] += (int)($row['total_tokens'] ?? 0);
            $byModel[$model]['errors'] += $status === 'success' ? 0 : 1;

            $endpoint = (string)$row['endpoint'];
            if (!isset($byEndpoint[$endpoint])) {
                $byEndpoint[$endpoint] = ['endpoint' => $endpoint, 'requests' => 0, 'tokens' => 0, 'errors' => 0];
            }
            $byEndpoint[$endpoint]['requests']++;
            $byEndpoint[$endpoint]['tokens'] += (int)($row['total_tokens'] ?? 0);
            $byEndpoint[$endpoint]['errors'] += $status === 'success' ? 0 : 1;
        }
        $summary['successRate']    = $summary['requests'] === 0 ? 0 : round($summary['success'] * 100 / $summary['requests'],
            1);
        $summary['averageLatency'] = $summary['latencyCount'] === 0 ? null : (int)round($summary['latencyTotal'] / $summary['latencyCount']);
        $budget                    = max(0, (int)AiModelSetting::getValue(AiModelSetting::DAILY_TOKEN_BUDGET, 0));
        $todayTokens               = isset($byDay[date('Y-m-d')]) ? $byDay[date('Y-m-d')]['tokens'] : 0;

        usort($byModel, static function ($left, $right) {
            return $right['tokens'] <=> $left['tokens'];
        });
        usort($byEndpoint, static function ($left, $right) {
            return $right['requests'] <=> $left['requests'];
        });

        return [
            'days'         => $days,
            'summary'      => $summary,
            'byDay'        => array_values($byDay),
            'byModel'      => array_values($byModel),
            'byEndpoint'   => array_values($byEndpoint),
            'recent'       => array_slice($rows, 0, 50),
            'capabilities' => $capabilities,
            'settings'     => [
                'textModel'        => AiModelSetting::getValue(AiModelSetting::TEXT_MODEL,
                    $capabilities['default_text_model'] ?? ''),
                'ttsModel'         => AiModelSetting::getValue(AiModelSetting::TTS_MODEL,
                    $capabilities['default_tts_model'] ?? ''),
                'dailyTokenBudget' => $budget,
            ],
            'budget'       => [
                'limit'   => $budget,
                'used'    => $todayTokens,
                'percent' => $budget === 0 ? 0 : min(100, round($todayTokens * 100 / $budget, 1)),
            ],
        ];
    }

    /**
     * @param $forceRefresh
     * @return array|bool[]
     */
    public function getCapabilities($forceRefresh = false)
    {
        if (!$this->aiApi instanceof AiApiClient || !$this->aiApi->isConfigured()) {
            return ['available' => false, 'text_models' => [], 'tts_models' => []];
        }

        $cacheKey = 'ai-operations-capabilities-v1';
        if (!$forceRefresh && Yii::$app->has('cache')) {
            $cached = Yii::$app->cache->get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        try {
            $response     = $this->aiApi->get('/api/v1/system/capabilities');
            $capabilities = array_merge(['available' => true], $response['data']);
            if (Yii::$app->has('cache')) {
                Yii::$app->cache->set($cacheKey, $capabilities, 300);
            }
            return $capabilities;
        } catch (Throwable $exception) {
            return ['available' => false, 'text_models' => [], 'tts_models' => [], 'error' => $exception->getMessage()];
        }
    }
}
