<?php

/** @var yii\web\View $this */
/** @var backend\dto\AdminDashboardData $dashboard */

use yii\helpers\Html;

$this->title = Yii::t('app', 'Dashboard');
$username = (string)Yii::$app->user->identity->username;
?>
<div class="admin-dashboard" data-admin-dashboard>
    <header class="admin-page-heading">
        <div>
            <span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'System overview')) ?></span>
            <h1><?= Html::encode(Yii::t('app', 'Good to see you, {username}', ['username' => $username])) ?></h1>
            <p><?= Html::encode(Yii::t('app', 'Monitor learning activity, content coverage and the internal AI service from one place.')) ?></p>
        </div>
        <span class="admin-updated-pill"><?= Html::encode(Yii::t('app', 'Updated {time}', ['time' => $dashboard->aiStatus['checkedAt']])) ?></span>
    </header>

    <section class="admin-kpi-grid" aria-label="<?= Html::encode(Yii::t('app', 'Key performance indicators')) ?>">
        <?php foreach ($dashboard->kpis as $kpi): ?>
            <article class="admin-kpi-card" data-kpi="<?= Html::encode($kpi['key']) ?>">
                <div>
                    <span class="admin-kpi-label"><?= Html::encode($kpi['label']) ?></span>
                    <strong><?= Yii::$app->formatter->asInteger($kpi['value']) ?></strong>
                    <small><?= Html::encode($kpi['detail']) ?></small>
                </div>
                <span class="admin-kpi-icon is-<?= Html::encode($kpi['tone']) ?>" aria-hidden="true">
                    <?= Html::encode($kpi['icon']) ?>
                </span>
            </article>
        <?php endforeach; ?>
    </section>

    <div class="admin-dashboard-grid admin-dashboard-grid-primary">
        <section class="admin-panel admin-attempt-chart" aria-labelledby="attempt-chart-title">
            <div class="admin-panel-heading">
                <div>
                    <span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Learning volume')) ?></span>
                    <h2 id="attempt-chart-title"><?= Html::encode(Yii::t('app', 'Attempts over the last 14 days')) ?></h2>
                </div>
            </div>
            <div class="admin-mini-bar-grid" role="img" aria-label="<?= Html::encode(Yii::t('app', 'Daily attempt counts for the last 14 days')) ?>">
                <?php foreach ($dashboard->charts['attemptsByDay'] as $point): ?>
                    <div class="admin-mini-bar-row">
                        <span><?= Html::encode($point['label']) ?></span>
                        <progress max="<?= (int)$point['maximum'] ?>" value="<?= (int)$point['value'] ?>">
                            <?= (int)$point['value'] ?>
                        </progress>
                        <strong><?= (int)$point['value'] ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="admin-panel admin-ai-panel is-<?= Html::encode($dashboard->aiStatus['state']) ?>" data-ai-status aria-labelledby="ai-status-title">
            <div class="admin-panel-heading">
                <div>
                    <span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Internal service')) ?></span>
                    <h2 id="ai-status-title"><?= Html::encode(Yii::t('app', 'FastAPI health')) ?></h2>
                </div>
                <span class="admin-status-badge is-<?= Html::encode($dashboard->aiStatus['state']) ?>">
                    <span aria-hidden="true"></span>
                    <?= Html::encode($dashboard->aiStatus['label']) ?>
                </span>
            </div>
            <p class="admin-ai-message"><?= Html::encode($dashboard->aiStatus['message']) ?></p>
            <dl class="admin-health-facts">
                <div><dt><?= Html::encode(Yii::t('app', 'Liveness')) ?></dt><dd><?= Html::encode($dashboard->aiStatus['live'] ? Yii::t('app', 'Passing') : Yii::t('app', 'Unavailable')) ?></dd></div>
                <div><dt><?= Html::encode(Yii::t('app', 'Provider ready')) ?></dt><dd><?= Html::encode($dashboard->aiStatus['ready'] ? Yii::t('app', 'Ready') : Yii::t('app', 'Not ready')) ?></dd></div>
                <div><dt><?= Html::encode(Yii::t('app', 'API contract')) ?></dt><dd><?= Html::encode($dashboard->aiStatus['apiVersion'] ?: '—') ?></dd></div>
                <div><dt><?= Html::encode(Yii::t('app', 'Check latency')) ?></dt><dd><?= $dashboard->aiStatus['latencyMs'] === null ? '—' : (int)$dashboard->aiStatus['latencyMs'] . ' ms' ?></dd></div>
            </dl>
            <?php if ($dashboard->aiStatus['skills']): ?>
                <div class="admin-capability-list" aria-label="<?= Html::encode(Yii::t('app', 'AI skill capabilities')) ?>">
                    <?php foreach ($dashboard->aiStatus['skills'] as $capability): ?>
                        <span><?= Html::encode($capability['name']) ?> · <?= Html::encode(Yii::t('app', $capability['status'])) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($dashboard->aiStatus['levels']): ?>
                <p class="admin-supported-levels"><?= Html::encode(Yii::t('app', 'Supported CEFR: {levels}', ['levels' => implode(', ', $dashboard->aiStatus['levels'])])) ?></p>
            <?php endif; ?>
        </section>
    </div>

    <div class="admin-dashboard-grid admin-dashboard-grid-secondary">
        <section class="admin-panel" aria-labelledby="score-chart-title">
            <div class="admin-panel-heading">
                <div>
                    <span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Performance')) ?></span>
                    <h2 id="score-chart-title"><?= Html::encode(Yii::t('app', 'Average score by skill')) ?></h2>
                </div>
            </div>
            <div class="admin-score-chart">
                <?php foreach ($dashboard->charts['averageScoreBySkill'] as $item): ?>
                    <div class="admin-score-row" data-skill="<?= Html::encode($item['skill']) ?>">
                        <div><strong><?= Html::encode($item['label']) ?></strong><span><?= Html::encode(Yii::t('app', '{count} scored attempts', ['count' => (int)$item['attempts']])) ?></span></div>
                        <progress max="100" value="<?= $item['average'] === null ? 0 : Html::encode($item['average']) ?>">
                            <?= Html::encode($item['display']) ?>
                        </progress>
                        <strong><?= Html::encode($item['display']) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="admin-panel" aria-labelledby="learner-distribution-title">
            <div class="admin-panel-heading">
                <div>
                    <span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'CEFR coverage')) ?></span>
                    <h2 id="learner-distribution-title"><?= Html::encode(Yii::t('app', 'Learners by skill and level')) ?></h2>
                </div>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-data-table admin-matrix-table">
                    <thead><tr><th><?= Html::encode(Yii::t('app', 'Skill')) ?></th><th>A1</th><th>A2</th><th>B1</th><th>B2</th><th>C1</th><th><?= Html::encode(Yii::t('app', 'Total')) ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($dashboard->charts['learnersBySkillLevel'] as $row): ?>
                        <tr>
                            <th><?= Html::encode($row['label']) ?></th>
                            <?php foreach ($row['levels'] as $count): ?><td><?= (int)$count ?></td><?php endforeach; ?>
                            <td><strong><?= (int)$row['total'] ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="admin-panel" aria-labelledby="content-overview-title">
        <div class="admin-panel-heading">
            <div>
                <span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Content inventory')) ?></span>
                <h2 id="content-overview-title"><?= Html::encode(Yii::t('app', 'Activities by skill and status')) ?></h2>
            </div>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-data-table">
                <thead><tr><th><?= Html::encode(Yii::t('app', 'Skill')) ?></th><th><?= Html::encode(Yii::t('app', 'Total')) ?></th><th><?= Html::encode(Yii::t('app', 'Active')) ?></th><th><?= Html::encode(Yii::t('app', 'Draft')) ?></th><th><?= Html::encode(Yii::t('app', 'Archived')) ?></th><th><?= Html::encode(Yii::t('app', 'Generated by AI')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($dashboard->activityBreakdown as $row): ?>
                    <tr data-activity-skill="<?= Html::encode($row['skill']) ?>">
                        <th><?= Html::encode($row['label']) ?></th>
                        <td><strong><?= (int)$row['total'] ?></strong></td>
                        <td><span class="admin-table-status is-active"><?= (int)$row['active'] ?></span></td>
                        <td><?= (int)$row['draft'] ?></td>
                        <td><?= (int)$row['archived'] ?></td>
                        <td><?= (int)$row['ai'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-panel" aria-labelledby="completion-title">
        <div class="admin-panel-heading">
            <div>
                <span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Completion quality')) ?></span>
                <h2 id="completion-title"><?= Html::encode(Yii::t('app', 'Completion rate and score by CEFR')) ?></h2>
            </div>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-data-table admin-completion-table">
                <thead><tr><th><?= Html::encode(Yii::t('app', 'Skill')) ?></th><th>A1</th><th>A2</th><th>B1</th><th>B2</th><th>C1</th></tr></thead>
                <tbody>
                <?php foreach ($dashboard->completionBreakdown as $row): ?>
                    <tr>
                        <th><?= Html::encode($row['skillLabel']) ?></th>
                        <?php foreach ($row['levels'] as $level): ?>
                            <td>
                                <strong><?= Html::encode(number_format($level['completionRate'], 1)) ?>%</strong>
                                <span><?= Html::encode(Yii::t('app', '{completed}/{attempts} complete · avg {average}', [
                                    'completed' => (int)$level['completed'],
                                    'attempts' => (int)$level['attempts'],
                                    'average' => $level['averageDisplay'],
                                ])) ?></span>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="admin-dashboard-grid admin-dashboard-grid-lists">
        <section class="admin-panel" aria-labelledby="recent-attempts-title">
            <div class="admin-panel-heading">
                <div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Learner activity')) ?></span><h2 id="recent-attempts-title"><?= Html::encode(Yii::t('app', 'Recent attempts')) ?></h2></div>
            </div>
            <?php if ($dashboard->recentAttempts): ?>
                <div class="admin-list">
                    <?php foreach ($dashboard->recentAttempts as $attempt): ?>
                        <article class="admin-list-item">
                            <span class="admin-list-avatar" aria-hidden="true"><?= Html::encode(mb_strtoupper(mb_substr($attempt['learner'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
                            <div><strong><?= Html::encode($attempt['learner']) ?></strong><span><?= Html::encode($attempt['skill']) ?> · <?= Html::encode($attempt['level']) ?> · <?= Html::encode($attempt['course']) ?></span></div>
                            <div class="admin-list-meta"><strong><?= Html::encode($attempt['scoreDisplay']) ?></strong><span><?= Html::encode($attempt['time']) ?></span></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="admin-empty-state"><?= Html::encode(Yii::t('app', 'No learner attempts have been submitted yet.')) ?></div>
            <?php endif; ?>
        </section>

        <section class="admin-panel" aria-labelledby="recent-content-title">
            <div class="admin-panel-heading">
                <div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Content activity')) ?></span><h2 id="recent-content-title"><?= Html::encode(Yii::t('app', 'Recently added activities')) ?></h2></div>
            </div>
            <?php if ($dashboard->recentContent): ?>
                <div class="admin-list">
                    <?php foreach ($dashboard->recentContent as $activity): ?>
                        <article class="admin-list-item">
                            <span class="admin-list-avatar is-content" aria-hidden="true"><?= Html::encode(mb_substr($activity['skill'], 0, 1, 'UTF-8')) ?></span>
                            <div><strong><?= Html::encode($activity['title']) ?></strong><span><?= Html::encode($activity['skill']) ?> · <?= Html::encode($activity['level']) ?> · <?= Html::encode($activity['topic']) ?></span></div>
                            <div class="admin-list-meta"><span class="admin-content-status is-<?= Html::encode($activity['status']) ?>"><?= Html::encode(Yii::t('app', $activity['status'])) ?></span><span><?= Html::encode($activity['time']) ?></span></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="admin-empty-state"><?= Html::encode(Yii::t('app', 'No four-skill activities are available.')) ?></div>
            <?php endif; ?>
        </section>
    </div>
</div>
