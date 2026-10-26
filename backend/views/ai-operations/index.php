<?php

/** @var yii\web\View $this */

/** @var array $data */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title  = Yii::t('app', 'AI Operations');
$this->params['topbarTitle'] = Yii::t('app', 'Token usage and model control');
$this->params['topbarEyebrow'] = Yii::t('app', 'AI operations');
$summary      = $data['summary'];
$capabilities = $data['capabilities'];
$formatNumber = static function ($value) {
    return number_format((int)$value, 0, ',', '.');
};
?>
<div class="admin-ai-ops">
    <header class="admin-page-heading">
        <div>
            <span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'AI operations')) ?></span>
            <h1><?= Html::encode(Yii::t('app', 'Token usage and model control')) ?></h1>
            <p><?= Html::encode(Yii::t('app',
                        'Monitor real Gemini usage metadata, errors, latency and the models used by EnglishWithHai.')) ?></p>
        </div>
        <div class="admin-heading-actions">
            <?= Html::beginForm(['/ai-operations/test-connection'], 'post') ?>
            <?= Html::submitButton(Yii::t('app', 'Test connection'), ['class' => 'admin-refresh-button']) ?>
            <?= Html::endForm() ?>
        </div>
    </header>

    <nav class="admin-period-tabs" aria-label="<?= Html::encode(Yii::t('app', 'Reporting period')) ?>">
        <?php foreach ([7, 30, 90] as $days): ?>
            <?= Html::a(Yii::t('app', '{days} days', ['days' => $days]), ['index', 'days' => $days], [
                    'class'        => 'admin-period-tab' . ($data['days'] === $days ? ' is-active' : ''),
                    'aria-current' => $data['days'] === $days ? 'page' : null,
            ]) ?>
        <?php endforeach; ?>
    </nav>

    <section class="admin-ai-kpis" aria-label="<?= Html::encode(Yii::t('app', 'AI usage summary')) ?>">
        <?php
        $cards = [
                [
                        Yii::t('app', 'Requests'),
                        $formatNumber($summary['requests']),
                        Yii::t('app', '{rate}% successful', ['rate' => $summary['successRate']]),
                ],
                [
                        Yii::t('app', 'Total tokens'),
                        $formatNumber($summary['totalTokens']),
                        Yii::t('app', 'Input {input} · Output {output}', [
                                'input'  => $formatNumber($summary['inputTokens']),
                                'output' => $formatNumber($summary['outputTokens']),
                        ]),
                ],
                [
                        Yii::t('app', 'Thinking tokens'),
                        $formatNumber($summary['thinkingTokens']),
                        Yii::t('app', 'Cached {count}', ['count' => $formatNumber($summary['cachedTokens'])]),
                ],
                [
                        Yii::t('app', 'Average latency'),
                        $summary['averageLatency'] === null ? '—' : $formatNumber($summary['averageLatency']) . ' ms',
                        Yii::t('app', 'Across completed requests'),
                ],
                [
                        Yii::t('app', 'Errors'),
                        $formatNumber($summary['errors']),
                        Yii::t('app', '{count} quota responses', ['count' => $summary['quota']]),
                ],
        ];
        foreach ($cards as $card): ?>
            <article class="admin-panel admin-ai-kpi">
                <span><?= Html::encode($card[0]) ?></span><strong><?= Html::encode($card[1]) ?></strong><small><?= Html::encode($card[2]) ?></small>
            </article>
        <?php endforeach; ?>
    </section>

    <div class="admin-dashboard-grid admin-ai-main-grid">
        <section class="admin-panel" aria-labelledby="ai-model-settings-title">
            <div class="admin-panel-heading">
                <div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Runtime configuration')) ?></span>
                    <h2 id="ai-model-settings-title"><?= Html::encode(Yii::t('app', 'Active models and budget')) ?></h2>
                </div>
                <span class="admin-status-badge is-<?= !empty($capabilities['available']) ? 'healthy' : 'offline' ?>"><span
                            aria-hidden="true"></span><?= Html::encode(!empty($capabilities['available']) ? Yii::t('app',
                            'Connected') : Yii::t('app', 'Unavailable')) ?></span></div>
            <p class="admin-ai-note"><?= Html::encode(Yii::t('app',
                        'Only models advertised by the authenticated FastAPI capability endpoint can be selected.')) ?></p>
            <?= Html::beginForm(['/ai-operations/update-models'], 'post', ['class' => 'admin-ai-settings-form']) ?>
            <label>
                <span><?= Html::encode(Yii::t('app', 'Text and evaluation model')) ?></span>
                <?= Html::dropDownList('text_model', $data['settings']['textModel'],
                        array_combine($capabilities['text_models'] ?? [], $capabilities['text_models'] ?? []) ?: [],
                        ['disabled' => empty($capabilities['available'])]) ?>
            </label>
            <label>
                <span><?= Html::encode(Yii::t('app', 'Listening TTS model')) ?></span>
                <?= Html::dropDownList('tts_model', $data['settings']['ttsModel'],
                        array_combine($capabilities['tts_models'] ?? [], $capabilities['tts_models'] ?? []) ?: [],
                        ['disabled' => empty($capabilities['available'])]) ?>
            </label>
            <label>
                <span><?= Html::encode(Yii::t('app', 'Daily token warning threshold')) ?></span>
                <?= Html::input('number', 'daily_token_budget', $data['settings']['dailyTokenBudget'],
                        ['min' => 0, 'max' => 1000000000, 'step' => 1000]) ?>
            </label>
            <?= Html::submitButton(Yii::t('app', 'Save AI settings'),
                    ['class' => 'admin-primary-button', 'disabled' => empty($capabilities['available'])]) ?>
            <?= Html::endForm() ?>
        </section>

        <section class="admin-panel" aria-labelledby="ai-budget-title">
            <div class="admin-panel-heading">
                <div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Daily guardrail')) ?></span>
                    <h2 id="ai-budget-title"><?= Html::encode(Yii::t('app', 'Token budget today')) ?></h2></div>
            </div>
            <div class="admin-budget-value"><strong><?= Html::encode($formatNumber($data['budget']['used'])) ?></strong><span>/ <?= $data['budget']['limit'] ? Html::encode($formatNumber($data['budget']['limit'])) : '∞' ?></span>
            </div>
            <progress class="admin-budget-progress" max="100"
                      value="<?= Html::encode($data['budget']['percent']) ?>"><?= Html::encode($data['budget']['percent']) ?>
                %
            </progress>
            <p class="admin-ai-note"><?= Html::encode($data['budget']['limit'] ? Yii::t('app',
                        '{percent}% of the warning threshold has been used.',
                        ['percent' => $data['budget']['percent']]) : Yii::t('app',
                        'No daily warning threshold is configured.')) ?></p>
            <p class="admin-ai-warning"><?= Html::encode(Yii::t('app',
                        'This threshold raises an operational warning; it does not expose or modify the provider API key.')) ?></p>
        </section>
    </div>

    <div class="admin-dashboard-grid admin-ai-main-grid">
        <section class="admin-panel" aria-labelledby="ai-model-usage-title">
            <div class="admin-panel-heading">
                <div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Model breakdown')) ?></span>
                    <h2 id="ai-model-usage-title"><?= Html::encode(Yii::t('app', 'Usage by model')) ?></h2></div>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-data-table">
                    <thead>
                    <tr>
                        <th><?= Html::encode(Yii::t('app', 'Model')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Requests')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Tokens')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Errors')) ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($data['byModel']): foreach ($data['byModel'] as $row): ?>
                        <tr>
                        <th><?= Html::encode($row['model']) ?></th>
                        <td><?= Html::encode($formatNumber($row['requests'])) ?></td>
                        <td><?= Html::encode($formatNumber($row['tokens'])) ?></td>
                        <td><?= Html::encode($formatNumber($row['errors'])) ?></td></tr><?php endforeach; else: ?>
                        <tr>
                        <td colspan="4" class="admin-no-data"><?= Html::encode(Yii::t('app',
                                    'No AI usage has been recorded for this period.')) ?></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="admin-panel" aria-labelledby="ai-endpoint-usage-title">
            <div class="admin-panel-heading">
                <div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Endpoint breakdown')) ?></span>
                    <h2 id="ai-endpoint-usage-title"><?= Html::encode(Yii::t('app', 'Requests by capability')) ?></h2>
                </div>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-data-table">
                    <thead>
                    <tr>
                        <th><?= Html::encode(Yii::t('app', 'Endpoint')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Requests')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Tokens')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Errors')) ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($data['byEndpoint']): foreach ($data['byEndpoint'] as $row): ?>
                        <tr>
                        <th><code><?= Html::encode($row['endpoint']) ?></code></th>
                        <td><?= Html::encode($formatNumber($row['requests'])) ?></td>
                        <td><?= Html::encode($formatNumber($row['tokens'])) ?></td>
                        <td><?= Html::encode($formatNumber($row['errors'])) ?></td></tr><?php endforeach; else: ?>
                        <tr>
                        <td colspan="4" class="admin-no-data"><?= Html::encode(Yii::t('app',
                                    'No endpoints have been called for this period.')) ?></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="admin-panel" aria-labelledby="ai-request-log-title">
        <div class="admin-panel-heading">
            <div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Request log')) ?></span>
                <h2 id="ai-request-log-title"><?= Html::encode(Yii::t('app', 'Recent AI requests')) ?></h2></div>
            <span class="admin-panel-note"><?= Html::encode(Yii::t('app',
                        'Prompts, answers and API keys are never stored here.')) ?></span></div>
        <div class="admin-table-wrap">
            <table class="admin-data-table admin-ai-log-table">
                <thead>
                <tr>
                    <th><?= Html::encode(Yii::t('app', 'Time')) ?></th>
                    <th><?= Html::encode(Yii::t('app', 'Endpoint')) ?></th>
                    <th><?= Html::encode(Yii::t('app', 'Model')) ?></th>
                    <th><?= Html::encode(Yii::t('app', 'Tokens')) ?></th>
                    <th><?= Html::encode(Yii::t('app', 'Latency')) ?></th>
                    <th><?= Html::encode(Yii::t('app', 'Status')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php if ($data['recent']): foreach ($data['recent'] as $row): ?>
                    <tr>
                    <td><?= Html::encode(date('d/m/Y H:i', (int)$row['created_at'])) ?></td>
                    <td><code><?= Html::encode($row['endpoint']) ?></code></td>
                    <td><?= Html::encode($row['model'] ?: '—') ?></td>
                    <td><?= Html::encode($row['total_tokens'] === null ? '—' : $formatNumber($row['total_tokens'])) ?></td>
                    <td><?= Html::encode($row['latency_ms'] === null ? '—' : $formatNumber($row['latency_ms']) . ' ms') ?></td>
                    <td>
                        <span class="admin-table-status is-<?= Html::encode($row['status']) ?>"><?= Html::encode(Yii::t('app',
                                    ucfirst($row['status']))) ?></span></td></tr><?php endforeach; else: ?>
                    <tr>
                    <td colspan="6" class="admin-no-data"><?= Html::encode(Yii::t('app',
                                'No AI requests have been logged yet.')) ?></td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
