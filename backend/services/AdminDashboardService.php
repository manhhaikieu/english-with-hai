<?php

namespace backend\services;

use backend\dto\AdminDashboardData;
use common\components\AiApiClient;
use common\models\SkillActivity;
use common\models\User;
use Throwable;
use Yii;
use yii\base\Component;
use yii\db\Connection;
use yii\db\Expression;
use yii\db\Query;
use yii\httpclient\Client;

/**
 * Provides normalized, query-free view data for the admin dashboard.
 */
class AdminDashboardService extends Component
{
    /** @var Connection|null */
    public $db;

    /** @var AiApiClient|null */
    public $aiApi;

    /** @var int|null Fixed clock used by deterministic tests. */
    public $now;

    /** @var int */
    public $healthTimeout = 2;

    public function init()
    {
        parent::init();

        if ($this->db === null && Yii::$app !== null) {
            $this->db = Yii::$app->db;
        }
        if ($this->aiApi === null && Yii::$app !== null && Yii::$app->has('aiApi')) {
            $this->aiApi = Yii::$app->get('aiApi');
        }
        $this->now = $this->now === null ? time() : (int)$this->now;
    }

    /**
     * @return \backend\dto\AdminDashboardData
     */
    public function getDashboardData()
    {
        $attemptThresholds = [
            'today'      => $this->startOfDay($this->now),
            'sevenDays'  => $this->startOfDay($this->now - 6 * 86400),
            'thirtyDays' => $this->startOfDay($this->now - 29 * 86400),
        ];

        $totals        = [
            'users'       => $this->countRows('{{%user}}'),
            'courses'     => $this->countRows('{{%course}}'),
            'enrollments' => $this->countRows('{{%user_course}}'),
            'activities'  => $this->countRows('{{%skill_activity}}'),
        ];
        $activeUsers   = [
            7  => $this->countDistinctAttemptUsers($attemptThresholds['sevenDays']),
            30 => $this->countDistinctAttemptUsers($attemptThresholds['thirtyDays']),
        ];
        $attemptCounts = [
            'today'      => $this->countAttemptsSince($attemptThresholds['today']),
            'sevenDays'  => $this->countAttemptsSince($attemptThresholds['sevenDays']),
            'thirtyDays' => $this->countAttemptsSince($attemptThresholds['thirtyDays']),
        ];

        $attemptSeries       = $this->getAttemptSeries(14);
        $averageScores       = $this->getAverageScoresBySkill();
        $learnerDistribution = $this->getLearnersBySkillLevel();
        $activityBreakdown   = $this->getActivityBreakdown();

        return new AdminDashboardData(
            $this->buildKpis($totals, $activeUsers, $attemptCounts),
            [
                'attemptsByDay'            => $attemptSeries,
                'attemptsSevenDayTotal'    => array_sum(array_column(array_slice($attemptSeries, -7), 'value')),
                'attemptsFourteenDayTotal' => array_sum(array_column($attemptSeries, 'value')),
                'attemptsSevenDayBySkill'  => $this->getAttemptSkillTotals(array_slice($attemptSeries, -7)),
                'attemptsFourteenDayBySkill' => $this->getAttemptSkillTotals($attemptSeries),
                'averageScoreBySkill'      => $averageScores,
                'learnersBySkillLevel'     => $learnerDistribution,
            ],
            $activityBreakdown,
            $this->getCompletionBreakdown(),
            $this->getRecentAttempts(),
            $this->getRecentContent(),
            $this->getAiStatus(),
            $this->buildAlerts($attemptCounts, $averageScores, $learnerDistribution, $activityBreakdown),
            $this->buildContentSummary($activityBreakdown)
        );
    }

    /**
     * @param array $attemptCounts
     * @param array $averageScores
     * @param array $learnerDistribution
     * @param array $activityBreakdown
     * @return array
     */
    private function buildAlerts(
        array $attemptCounts,
        array $averageScores,
        array $learnerDistribution,
        array $activityBreakdown
    ) {
        $alerts = [];
        if ($attemptCounts['today'] === 0) {
            $alerts[] = [
                'key'    => 'no-attempts-today',
                'title'  => $this->translate('No attempts have been submitted today'),
                'detail' => $this->translate('The most recent attempt was at {time}', [
                    'time' => $this->getLatestAttemptTime(),
                ]),
                'url'    => ['/skill-attempt/index'],
            ];
        }

        $scoresBySkill = array_column($averageScores, null, 'skill');
        foreach ($activityBreakdown as $row) {
            if ($row['active'] > 0 && (int)($scoresBySkill[$row['skill']]['attempts'] ?? 0) === 0) {
                $alerts[] = [
                    'key'    => 'ungraded-' . $row['skill'],
                    'title'  => $this->translate('{skill} practice has no graded submissions',
                        ['skill' => $row['label']]),
                    'detail' => $this->translate('{count} active activities are waiting for score data',
                        ['count' => $row['active']]),
                    'url'    => ['/skill-activity/index', 'skill' => $row['skill']],
                ];
                break;
            }
        }

        $missingLevels = [];
        foreach (['A2', 'B1', 'B2'] as $level) {
            $levelTotal = 0;
            foreach ($learnerDistribution as $row) {
                $levelTotal += (int)($row['levels'][$level] ?? 0);
            }
            if ($levelTotal === 0) {
                $missingLevels[] = $level;
            }
        }
        if ($missingLevels) {
            $alerts[] = [
                'key'    => 'cefr-gap',
                'title'  => $this->translate('No learners are currently at {levels}',
                    ['levels' => implode(', ', $missingLevels)]),
                'detail' => $this->translate('CEFR coverage is concentrated in the remaining levels'),
                'url'    => ['/user/index'],
            ];
        }

        return array_slice($alerts, 0, 3);
    }

    /**
     * @param array $rows
     * @return int[]
     */
    private function buildContentSummary(array $rows)
    {
        $summary = ['total' => 0, 'active' => 0, 'draft' => 0, 'archived' => 0, 'ai' => 0];
        foreach ($rows as $row) {
            foreach ($summary as $key => $value) {
                $summary[$key] += (int)$row[$key];
            }
        }

        return $summary;
    }

    /**
     * @return false|string
     */
    private function getLatestAttemptTime()
    {
        $timestamp = (new Query())->from('{{%skill_attempt}}')->max('created_at', $this->db);

        return $timestamp ? $this->formatDateTime((int)$timestamp) : $this->translate('No attempts yet');
    }

    /**
     * @param array $totals
     * @param array $activeUsers
     * @param array $attemptCounts
     * @return array[]
     */
    private function buildKpis(array $totals, array $activeUsers, array $attemptCounts)
    {
        return [
            [
                'key'    => 'users',
                'label'  => $this->translate('Total users'),
                'value'  => $totals['users'],
                'detail' => $this->translate('{count} active in the last 30 days', ['count' => $activeUsers[30]]),
                'tone'   => 'violet',
                'icon'   => 'US',
            ],
            [
                'key'    => 'active-seven-days',
                'label'  => $this->translate('Active learners'),
                'value'  => $activeUsers[7],
                'detail' => $this->translate('Submitted an attempt in 7 days'),
                'tone'   => 'teal',
                'icon'   => '7D',
            ],
            [
                'key'    => 'courses',
                'label'  => $this->translate('Courses'),
                'value'  => $totals['courses'],
                'detail' => $this->translate('{count} total enrollments', ['count' => $totals['enrollments']]),
                'tone'   => 'blue',
                'icon'   => 'CO',
            ],
            [
                'key'    => 'activities',
                'label'  => $this->translate('Skill activities'),
                'value'  => $totals['activities'],
                'detail' => $this->translate('Across Reading, Listening, Writing and Speaking'),
                'tone'   => 'amber',
                'icon'   => 'AC',
            ],
            [
                'key'    => 'attempts-today',
                'label'  => $this->translate('Attempts today'),
                'value'  => $attemptCounts['today'],
                'detail' => $this->translate('{count} in the last 7 days', ['count' => $attemptCounts['sevenDays']]),
                'tone'   => 'rose',
                'icon'   => 'TD',
            ],
            [
                'key'    => 'attempts-thirty-days',
                'label'  => $this->translate('30-day attempts'),
                'value'  => $attemptCounts['thirtyDays'],
                'detail' => $this->translate('All four practice skills'),
                'tone'   => 'indigo',
                'icon'   => '30',
            ],
        ];
    }

    /**
     * @param $table
     * @return int
     */
    private function countRows($table)
    {
        return (int)(new Query())->from($table)->count('*', $this->db);
    }

    /**
     * @param $since
     * @return int
     */
    private function countDistinctAttemptUsers($since)
    {
        return (int)(new Query())
            ->from('{{%skill_attempt}}')
            ->where(['>=', 'created_at', $since])
            ->count(new Expression('DISTINCT [[user_id]]'), $this->db);
    }

    /**
     * @param $since
     * @return int
     */
    private function countAttemptsSince($since)
    {
        return (int)(new Query())
            ->from('{{%skill_attempt}}')
            ->where(['>=', 'created_at', $since])
            ->count('*', $this->db);
    }

    /**
     * @param $days
     * @return array
     */
    private function getAttemptSeries($days)
    {
        $days       = max(1, (int)$days);
        $start      = $this->startOfDay($this->now - ($days - 1) * 86400);
        $counts = [];
        $rows   = (new Query())
            ->select(['created_at', 'skill'])
            ->from('{{%skill_attempt}}')
            ->where(['>=', 'created_at', $start])
            ->all($this->db);

        foreach ($rows as $row) {
            $key   = date('Y-m-d', (int)$row['created_at']);
            $skill = (string)$row['skill'];
            if (!in_array($skill, SkillActivity::getSkills(), true)) {
                continue;
            }
            $counts[$key][$skill] = ($counts[$key][$skill] ?? 0) + 1;
        }

        $series = [];
        for ($index = 0; $index < $days; $index++) {
            $timestamp = $start + $index * 86400;
            $key       = date('Y-m-d', $timestamp);
            $skillCounts = [];
            foreach (SkillActivity::getSkills() as $skill) {
                $skillCounts[$skill] = (int)($counts[$key][$skill] ?? 0);
            }
            $series[] = [
                'date'  => $key,
                'label' => date('d/m', $timestamp),
                'value' => array_sum($skillCounts),
                'skills' => $skillCounts,
            ];
        }

        $maximum = max(1, ...array_column($series, 'value'));
        foreach ($series as &$item) {
            $item['maximum'] = $maximum;
        }
        unset($item);

        return $series;
    }

    /**
     * @param array $series
     * @return int[]
     */
    private function getAttemptSkillTotals(array $series)
    {
        $totals = array_fill_keys(SkillActivity::getSkills(), 0);
        foreach ($series as $point) {
            foreach ($totals as $skill => $total) {
                $totals[$skill] += (int)($point['skills'][$skill] ?? 0);
            }
        }

        return $totals;
    }

    /**
     * @return array
     */
    private function getAverageScoresBySkill()
    {
        $rows = (new Query())
            ->select([
                'skill',
                'average_score'   => new Expression('AVG([[score]])'),
                'scored_attempts' => new Expression('COUNT([[score]])'),
            ])
            ->from('{{%skill_attempt}}')
            ->where(['not', ['score' => null]])
            ->groupBy('skill')
            ->indexBy('skill')
            ->all($this->db);

        $result = [];
        foreach (SkillActivity::getSkills() as $skill) {
            $row      = $rows[$skill] ?? null;
            $average  = $row ? round((float)$row['average_score'], 1) : null;
            $result[] = [
                'skill'    => $skill,
                'label'    => $this->skillLabel($skill),
                'average'  => $average,
                'display'  => $average === null ? $this->translate('No data') : number_format($average, 1) . '/100',
                'attempts' => $row ? (int)$row['scored_attempts'] : 0,
            ];
        }

        return $result;
    }

    /**
     * @return array
     */
    private function getLearnersBySkillLevel()
    {
        $rows   = (new Query())
            ->select([
                'skill',
                'level',
                'learner_count' => new Expression('COUNT(DISTINCT [[user_id]])'),
            ])
            ->from('{{%skill_progress}}')
            ->groupBy(['skill', 'level'])
            ->all($this->db);
        $lookup = [];
        foreach ($rows as $row) {
            $lookup[$row['skill']][$row['level']] = (int)$row['learner_count'];
        }

        $result = [];
        foreach (SkillActivity::getSkills() as $skill) {
            $levels = [];
            foreach (SkillActivity::getLevels() as $level) {
                $levels[$level] = (int)($lookup[$skill][$level] ?? 0);
            }
            $result[] = [
                'skill'  => $skill,
                'label'  => $this->skillLabel($skill),
                'levels' => $levels,
                'total'  => array_sum($levels),
            ];
        }

        return $result;
    }

    /**
     * @return array
     */
    private function getActivityBreakdown()
    {
        $rows = (new Query())
            ->select([
                'skill',
                'total'    => new Expression('COUNT(*)'),
                'active'   => new Expression("SUM(CASE WHEN [[status]] = 'active' THEN 1 ELSE 0 END)"),
                'draft'    => new Expression("SUM(CASE WHEN [[status]] = 'draft' THEN 1 ELSE 0 END)"),
                'archived' => new Expression("SUM(CASE WHEN [[status]] = 'archived' THEN 1 ELSE 0 END)"),
                'ai'       => new Expression("SUM(CASE WHEN [[source]] = 'ai' THEN 1 ELSE 0 END)"),
            ])
            ->from('{{%skill_activity}}')
            ->groupBy('skill')
            ->indexBy('skill')
            ->all($this->db);

        $result = [];
        foreach (SkillActivity::getSkills() as $skill) {
            $row      = $rows[$skill] ?? [];
            $result[] = [
                'skill'    => $skill,
                'label'    => $this->skillLabel($skill),
                'total'    => (int)($row['total'] ?? 0),
                'active'   => (int)($row['active'] ?? 0),
                'draft'    => (int)($row['draft'] ?? 0),
                'archived' => (int)($row['archived'] ?? 0),
                'ai'       => (int)($row['ai'] ?? 0),
                'activePercent' => (int)($row['total'] ?? 0) === 0
                    ? 0
                    : round((int)($row['active'] ?? 0) * 100 / (int)$row['total'], 1),
            ];
        }

        return $result;
    }

    /**
     * @return array
     */
    private function getCompletionBreakdown()
    {
        $rows   = (new Query())
            ->select([
                'skill',
                'level',
                'attempts'      => new Expression('COUNT(*)'),
                'completed'     => new Expression('SUM(CASE WHEN [[score]] IS NOT NULL AND [[completed_at]] IS NOT NULL THEN 1 ELSE 0 END)'),
                'average_score' => new Expression('AVG([[score]])'),
            ])
            ->from('{{%skill_attempt}}')
            ->groupBy(['skill', 'level'])
            ->all($this->db);
        $lookup = [];
        foreach ($rows as $row) {
            $lookup[$row['skill']][$row['level']] = $row;
        }

        $result = [];
        foreach (SkillActivity::getSkills() as $skill) {
            $levels = [];
            foreach (SkillActivity::getLevels() as $level) {
                $row       = $lookup[$skill][$level] ?? [];
                $attempts  = (int)($row['attempts'] ?? 0);
                $completed = (int)($row['completed'] ?? 0);
                $average   = isset($row['average_score']) ? round((float)$row['average_score'], 1) : null;
                $levels[]  = [
                    'level'          => $level,
                    'attempts'       => $attempts,
                    'completed'      => $completed,
                    'completionRate' => $attempts === 0 ? 0.0 : round($completed * 100 / $attempts, 1),
                    'averageScore'   => $average,
                    'averageDisplay' => $average === null ? '—' : number_format($average, 1),
                ];
            }
            $result[] = [
                'skill'      => $skill,
                'skillLabel' => $this->skillLabel($skill),
                'levels'     => $levels,
            ];
        }

        return $result;
    }

    /**
     * @return array|array[]
     */
    private function getRecentAttempts()
    {
        $rows = (new Query())
            ->select([
                'attempt.id',
                'attempt.skill',
                'attempt.level',
                'attempt.score',
                'attempt.created_at',
                'attempt.user_id',
                'user.username',
                'user.avatar',
                'course.title AS course_title',
            ])
            ->from(['attempt' => '{{%skill_attempt}}'])
            ->leftJoin(['user' => '{{%user}}'], '[[user.id]] = [[attempt.user_id]]')
            ->leftJoin(['course' => '{{%course}}'], '[[course.id]] = [[attempt.course_id]]')
            ->orderBy(['attempt.created_at' => SORT_DESC, 'attempt.id' => SORT_DESC])
            ->limit(8)
            ->all($this->db);

        return array_map(function ($row) {
            $score = $row['score'] === null ? null : (int)$row['score'];
            return [
                'id'           => (int)$row['id'],
                'learnerId'    => (int)$row['user_id'],
                'learner'      => (string)($row['username'] ?: $this->translate('Unknown learner')),
                'avatar'       => trim((string)($row['avatar'] ?? '')),
                'course'       => (string)($row['course_title'] ?: $this->translate('Unknown course')),
                'skill'        => $this->skillLabel($row['skill']),
                'level'        => (string)$row['level'],
                'score'        => $score,
                'scoreDisplay' => $score === null ? $this->translate('Pending') : $score . '/100',
                'time'         => $this->formatDateTime((int)$row['created_at']),
            ];
        }, $rows);
    }

    /**
     * @return array|array[]
     */
    private function getRecentContent()
    {
        $rows = (new Query())
            ->select(['id', 'skill', 'level', 'topic', 'status', 'source', 'content_json', 'created_at'])
            ->from('{{%skill_activity}}')
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(6)
            ->all($this->db);

        return array_map(function ($row) {
            $content = json_decode((string)$row['content_json'], true);
            $title   = is_array($content) ? trim((string)($content['title'] ?? '')) : '';
            return [
                'id'     => (int)$row['id'],
                'title'  => $title !== ''
                    ? $title
                    : $this->translate('{skill} activity #{id}', [
                        'skill' => $this->skillLabel($row['skill']),
                        'id'    => $row['id'],
                    ]),
                'skill'  => $this->skillLabel($row['skill']),
                'skillKey' => (string)$row['skill'],
                'level'  => (string)$row['level'],
                'topic'  => (string)$row['topic'],
                'status' => (string)$row['status'],
                'source' => (string)$row['source'],
                'time'   => $this->formatDateTime((int)$row['created_at']),
            ];
        }, $rows);
    }

    /**
     * @return []|array|array[]|bool[]|int[]|string[]
     */
    private function getAiStatus()
    {
        $base = [
            'state'      => 'disabled',
            'label'      => $this->translate('Not configured'),
            'message'    => $this->translate('The internal AI service is not configured for this environment.'),
            'live'       => false,
            'ready'      => false,
            'apiVersion' => null,
            'skills'     => [],
            'levels'     => [],
            'latencyMs'  => null,
            'checkedAt'  => $this->formatDateTime($this->now),
        ];
        if (!$this->aiApi instanceof AiApiClient || !$this->aiApi->isConfigured()) {
            return $base;
        }

        $startedAt = microtime(true);
        try {
            $live = $this->sendAiRequest('/health/live', false);
            if (!$live['ok'] || ($live['data']['status'] ?? '') !== 'alive') {
                return array_merge($base, [
                    'state'     => 'offline',
                    'label'     => $this->translate('Offline'),
                    'message'   => $this->translate('FastAPI did not answer the liveness check.'),
                    'latencyMs' => $this->elapsedMilliseconds($startedAt),
                ]);
            }

            $ready          = $this->sendAiRequest('/health/ready', false);
            $capabilities   = $this->sendAiRequest('/api/v1/system/capabilities', true);
            $capabilityData = $capabilities['data']['data'] ?? [];
            $skills         = [];
            foreach ((array)($capabilityData['skills'] ?? []) as $item) {
                if (is_array($item) && isset($item['skill'])) {
                    $skills[] = [
                        'name'   => $this->skillLabel((string)$item['skill']),
                        'status' => (string)($item['status'] ?? 'unknown'),
                    ];
                }
            }
            $isReady               = $ready['ok'] && ($ready['data']['status'] ?? '') === 'ready';
            $capabilitiesAvailable = $capabilities['ok'] && is_array($capabilityData);

            return array_merge($base, [
                'state'      => $isReady && $capabilitiesAvailable ? 'healthy' : 'degraded',
                'label'      => $isReady && $capabilitiesAvailable
                    ? $this->translate('Operational')
                    : $this->translate('Degraded'),
                'message'    => $isReady
                    ? ($capabilitiesAvailable
                        ? $this->translate('FastAPI is ready and its capability contract is available.')
                        : $this->translate('FastAPI is ready, but capabilities could not be loaded.'))
                    : $this->translate('FastAPI is alive, but its AI provider is not ready.'),
                'live'       => true,
                'ready'      => $isReady,
                'apiVersion' => $capabilityData['api_version'] ?? null,
                'skills'     => $skills,
                'levels'     => array_values((array)($capabilityData['supported_levels'] ?? [])),
                'latencyMs'  => $this->elapsedMilliseconds($startedAt),
            ]);
        } catch (Throwable $exception) {
            Yii::warning('Admin AI health check failed: ' . $exception->getMessage(), __METHOD__);

            return array_merge($base, [
                'state'     => 'offline',
                'label'     => $this->translate('Offline'),
                'message'   => $this->translate('FastAPI is currently unreachable. Learning data remains available.'),
                'latencyMs' => $this->elapsedMilliseconds($startedAt),
            ]);
        }
    }

    private function sendAiRequest($path, $authenticated)
    {
        $headers = ['Accept' => 'application/json'];
        if ($authenticated) {
            $headers['Authorization'] = 'Bearer ' . $this->aiApi->internalApiKey;
            $headers['X-Request-ID']  = $this->generateRequestId();
        }
        $response = (new Client())->createRequest()
                                  ->setMethod('GET')
                                  ->setUrl($this->aiApi->baseUrl . $path)
                                  ->addHeaders($headers)
                                  ->setOptions([
                                      'timeout'        => max(1, (int)$this->healthTimeout),
                                      'followLocation' => false,
                                  ])
                                  ->send();

        return [
            'ok'         => $response->isOk,
            'statusCode' => (int)$response->statusCode,
            'data'       => is_array($response->data) ? $response->data : [],
        ];
    }

    private function elapsedMilliseconds($startedAt)
    {
        return (int)round((microtime(true) - $startedAt) * 1000);
    }

    private function generateRequestId()
    {
        $data        = random_bytes(16);
        $data[6]     = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8]     = chr((ord($data[8]) & 0x3f) | 0x80);
        $hexadecimal = bin2hex($data);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hexadecimal, 0, 8),
            substr($hexadecimal, 8, 4),
            substr($hexadecimal, 12, 4),
            substr($hexadecimal, 16, 4),
            substr($hexadecimal, 20)
        );
    }

    private function skillLabel($skill)
    {
        $labels = [
            SkillActivity::SKILL_READING   => 'Reading',
            SkillActivity::SKILL_LISTENING => 'Listening',
            SkillActivity::SKILL_WRITING   => 'Writing',
            SkillActivity::SKILL_SPEAKING  => 'Speaking',
        ];

        $label = $labels[$skill] ?? ucfirst((string)$skill);

        return $this->translate($label);
    }

    private function translate($message, array $params = [])
    {
        if (Yii::$app !== null) {
            return Yii::t('app', $message, $params);
        }

        $replacements = [];
        foreach ($params as $key => $value) {
            $replacements['{' . $key . '}'] = $value;
        }

        return strtr($message, $replacements);
    }

    private function formatDateTime($timestamp)
    {
        return date('d/m/Y H:i', $timestamp);
    }

    private function startOfDay($timestamp)
    {
        return strtotime(date('Y-m-d 00:00:00', (int)$timestamp));
    }
}
