<?php

/** @var yii\web\View $this */
/** @var backend\dto\AdminDashboardData $dashboard */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Dashboard');
$username    = (string)Yii::$app->user->identity->username;
$this->params['topbarEyebrow'] = Yii::t('app', 'System overview');
$this->params['topbarTitle'] = Yii::t('app', 'Good to see you, {username}', ['username' => $username]);
$skillIcons  = ['reading' => '▣', 'listening' => '◉', 'writing' => '⌁', 'speaking' => '●'];
$skillLabels = [
        'reading'   => Yii::t('app', 'Reading'),
        'listening' => Yii::t('app', 'Listening'),
        'writing'   => Yii::t('app', 'Writing'),
        'speaking'  => Yii::t('app', 'Speaking'),
];
?>
<div class="admin-dashboard" data-admin-dashboard>
    <header class="admin-page-heading admin-dashboard-subheading">
        <div>
            <p><?= Html::encode(Yii::t('app', 'Monitor learning activity, content coverage and the internal AI service from one place.')) ?></p>
        </div>
        <div class="admin-heading-actions">
            <span class="admin-updated-text"><?= Html::encode(Yii::t('app', 'Updated {time}', ['time' => $dashboard->aiStatus['checkedAt']])) ?></span>
            <button class="admin-refresh-button" type="button" data-dashboard-refresh><span aria-hidden="true">↻</span><?= Html::encode(Yii::t('app', 'Refresh')) ?></button>
        </div>
    </header>

    <?php if ($dashboard->alerts): ?>
        <section class="admin-alert-strip" aria-label="<?= Html::encode(Yii::t('app', 'Items needing attention')) ?>">
            <?php foreach ($dashboard->alerts as $alert): ?>
                <a href="<?= Url::to($alert['url']) ?>" class="admin-alert-item" data-alert="<?= Html::encode($alert['key']) ?>">
                    <span class="admin-alert-icon" aria-hidden="true">!</span>
                    <span><strong><?= Html::encode($alert['title']) ?></strong><small><?= Html::encode($alert['detail']) ?></small></span>
                </a>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <section class="admin-kpi-grid" aria-label="<?= Html::encode(Yii::t('app', 'Key performance indicators')) ?>">
        <?php foreach ($dashboard->kpis as $kpi): ?>
            <article class="admin-kpi-card" data-kpi="<?= Html::encode($kpi['key']) ?>">
                <span class="admin-kpi-label"><?= Html::encode($kpi['label']) ?></span>
                <strong><?= Yii::$app->formatter->asInteger($kpi['value']) ?></strong>
                <small><?= Html::encode($kpi['detail']) ?></small>
            </article>
        <?php endforeach; ?>
    </section>

    <div class="admin-dashboard-grid admin-dashboard-grid-primary">
        <section class="admin-panel admin-attempt-chart" aria-labelledby="attempt-chart-title">
            <div class="admin-panel-heading">
                <div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Learning volume')) ?></span><h2 id="attempt-chart-title" data-chart-title><?= Html::encode(Yii::t('app', 'Attempts over the last 7 days')) ?></h2></div>
                <div class="admin-period-switch" role="group" aria-label="<?= Html::encode(Yii::t('app', 'Chart period')) ?>">
                    <button type="button" class="is-active" data-chart-period="7" aria-pressed="true"><?= Html::encode(Yii::t('app', '7 days')) ?></button>
                    <button type="button" data-chart-period="14" aria-pressed="false"><?= Html::encode(Yii::t('app', '14 days')) ?></button>
                </div>
            </div>
            <p class="admin-chart-summary" data-chart-summary data-template="<?= Html::encode(Yii::t('app', 'Total {count} attempts · peak {peak} attempts')) ?>"><?= Html::encode(Yii::t('app', 'Total {count} attempts · peak {peak} attempts', ['count' => $dashboard->charts['attemptsSevenDayTotal'], 'peak' => max(array_column($dashboard->charts['attemptsByDay'], 'value'))])) ?></p>
            <div class="admin-chart-legend" aria-label="<?= Html::encode(Yii::t('app', 'Attempts by skill')) ?>">
                <?php foreach ($skillLabels as $skill => $label): ?>
                    <span class="is-<?= Html::encode($skill) ?>" data-chart-legend data-seven-count="<?= (int)$dashboard->charts['attemptsSevenDayBySkill'][$skill] ?>" data-fourteen-count="<?= (int)$dashboard->charts['attemptsFourteenDayBySkill'][$skill] ?>">
                        <i aria-hidden="true"></i><?= Html::encode($label) ?> <strong data-chart-skill-count><?= (int)$dashboard->charts['attemptsSevenDayBySkill'][$skill] ?></strong>
                    </span>
                <?php endforeach; ?>
            </div>
            <div class="admin-column-chart" role="img" aria-label="<?= Html::encode(Yii::t('app', 'Daily attempt history')) ?>" data-seven-total="<?= (int)$dashboard->charts['attemptsSevenDayTotal'] ?>" data-fourteen-total="<?= (int)$dashboard->charts['attemptsFourteenDayTotal'] ?>">
                <?php foreach ($dashboard->charts['attemptsByDay'] as $index => $point): ?>
                    <div class="admin-column-item<?= $index < 7 ? ' is-older' : '' ?>" data-chart-point data-value="<?= (int)$point['value'] ?>" data-maximum="<?= (int)$point['maximum'] ?>">
                        <span class="admin-column-track">
                            <strong class="admin-column-value"><?= (int)$point['value'] ?></strong>
                            <span class="admin-column-stack">
                            <?php foreach ($skillLabels as $skill => $label): ?>
                                <span
                                    class="admin-column-segment is-<?= Html::encode($skill) ?>"
                                    data-skill-value="<?= (int)$point['skills'][$skill] ?>"
                                    data-tooltip-title="<?= Html::encode($label) ?>"
                                    data-tooltip-count="<?= Html::encode(Yii::t('app', '{count} attempts', ['count' => $point['skills'][$skill]])) ?>"
                                    data-tooltip-date="<?= Html::encode($point['label']) ?>"
                                    role="img"
                                    tabindex="<?= $point['skills'][$skill] > 0 ? '0' : '-1' ?>"
                                    aria-label="<?= Html::encode(Yii::t('app', '{date}: {skill} · {count} attempts', ['date' => $point['label'], 'skill' => $label, 'count' => $point['skills'][$skill]])) ?>"
                                ></span>
                            <?php endforeach; ?>
                            </span>
                        </span>
                        <small><?= Html::encode($point['label']) ?></small>
                    </div>
                <?php endforeach; ?>
                <div class="admin-chart-tooltip" data-chart-tooltip role="tooltip" aria-hidden="true">
                    <strong data-chart-tooltip-title></strong>
                    <span data-chart-tooltip-detail></span>
                </div>
            </div>
        </section>

        <section class="admin-panel admin-ai-panel is-<?= Html::encode($dashboard->aiStatus['state']) ?>" data-ai-status aria-labelledby="ai-status-title">
            <div class="admin-panel-heading"><div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Internal service')) ?></span><h2 id="ai-status-title"><?= Html::encode(Yii::t('app', 'FastAPI health')) ?></h2></div><span class="admin-status-badge is-<?= Html::encode($dashboard->aiStatus['state']) ?>"><span aria-hidden="true"></span><?= Html::encode($dashboard->aiStatus['label']) ?></span></div>
            <p class="admin-ai-message"><?= Html::encode($dashboard->aiStatus['message']) ?></p>
            <dl class="admin-health-facts">
                <div><dt><?= Html::encode(Yii::t('app', 'Liveness')) ?></dt><dd><?= Html::encode($dashboard->aiStatus['live'] ? Yii::t('app', 'Passing') : Yii::t('app', 'Unavailable')) ?></dd></div>
                <div><dt><?= Html::encode(Yii::t('app', 'Provider ready')) ?></dt><dd><?= Html::encode($dashboard->aiStatus['ready'] ? Yii::t('app', 'Ready') : Yii::t('app', 'Not ready')) ?></dd></div>
                <div><dt><?= Html::encode(Yii::t('app', 'API contract')) ?></dt><dd><?= Html::encode($dashboard->aiStatus['apiVersion'] ?: '—') ?></dd></div>
                <div><dt><?= Html::encode(Yii::t('app', 'Check latency')) ?></dt><dd><?= $dashboard->aiStatus['latencyMs'] === null ? '—' : (int)$dashboard->aiStatus['latencyMs'] . ' ms' ?></dd></div>
            </dl>
            <?php if ($dashboard->aiStatus['skills']): ?><h3 class="admin-capability-title"><?= Html::encode(Yii::t('app', 'Scoring by skill')) ?></h3><div class="admin-capability-list"><?php foreach ($dashboard->aiStatus['skills'] as $capability): ?><span><?= Html::encode($capability['name']) ?> · <?= Html::encode(Yii::t('app', $capability['status'])) ?></span><?php endforeach; ?></div><?php endif; ?>
            <?php if ($dashboard->aiStatus['levels']): ?><p class="admin-supported-levels"><?= Html::encode(Yii::t('app', 'Supported CEFR: {levels}', ['levels' => implode(', ', $dashboard->aiStatus['levels'])])) ?></p><?php endif; ?>
            <?= Html::a(Yii::t('app', 'View token usage and models'), ['/ai-operations/index'], ['class' => 'admin-ai-ops-link']) ?>
        </section>
    </div>

    <div class="admin-dashboard-grid admin-dashboard-grid-secondary">
        <section class="admin-panel" aria-labelledby="score-chart-title">
            <div class="admin-panel-heading"><div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Performance')) ?></span><h2 id="score-chart-title"><?= Html::encode(Yii::t('app', 'Average score by skill')) ?></h2></div></div>
            <div class="admin-score-chart">
                <?php foreach ($dashboard->charts['averageScoreBySkill'] as $item): ?>
                    <div class="admin-score-row" data-skill="<?= Html::encode($item['skill']) ?>"><span class="admin-skill-icon" aria-hidden="true"><?= Html::encode($skillIcons[$item['skill']] ?? '•') ?></span><div><strong><?= Html::encode($item['label']) ?></strong><span><?= Html::encode(Yii::t('app', '{count} scored attempts', ['count' => (int)$item['attempts']])) ?></span></div><div class="admin-score-meter"><progress max="100" value="<?= $item['average'] === null ? 0 : Html::encode($item['average']) ?>"><?= Html::encode($item['display']) ?></progress><strong><?= Html::encode($item['display']) ?></strong></div></div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="admin-panel" aria-labelledby="learner-distribution-title">
            <div class="admin-panel-heading"><div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'CEFR coverage')) ?></span><h2 id="learner-distribution-title"><?= Html::encode(Yii::t('app', 'Learners by skill and level')) ?></h2></div></div>
            <div class="admin-table-wrap"><table class="admin-data-table admin-matrix-table"><thead><tr><th><?= Html::encode(Yii::t('app', 'Skill')) ?></th><?php foreach (\common\models\SkillActivity::getLevels() as $level): ?><th><?= Html::encode($level) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($dashboard->charts['learnersBySkillLevel'] as $row): ?><tr data-skill="<?= Html::encode($row['skill']) ?>"><th><?= Html::encode($row['label']) ?></th><?php foreach ($row['levels'] as $count): ?><td><span><?= (int)$count ?></span></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
        </section>
    </div>

    <section class="admin-panel admin-content-panel" aria-labelledby="content-overview-title">
        <div class="admin-panel-heading"><div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Content inventory')) ?></span><h2 id="content-overview-title"><?= Html::encode(Yii::t('app', 'Activities by skill and status')) ?></h2></div><span class="admin-panel-note"><?= Html::encode(Yii::t('app', '{total} activities · {ai} AI generated', ['total' => $dashboard->contentSummary['total'], 'ai' => $dashboard->contentSummary['ai']])) ?></span></div>
        <div class="admin-table-wrap"><table class="admin-data-table admin-inventory-table"><thead><tr><th><?= Html::encode(Yii::t('app', 'Skill')) ?></th><th><?= Html::encode(Yii::t('app', 'Total')) ?></th><th><?= Html::encode(Yii::t('app', 'Active')) ?></th><th><?= Html::encode(Yii::t('app', 'Draft')) ?></th><th><?= Html::encode(Yii::t('app', 'Archived')) ?></th><th><?= Html::encode(Yii::t('app', 'Generated by AI')) ?></th></tr></thead><tbody><?php foreach ($dashboard->activityBreakdown as $row): ?><tr data-activity-skill="<?= Html::encode($row['skill']) ?>"><th><span class="admin-skill-icon" aria-hidden="true"><?= Html::encode($skillIcons[$row['skill']] ?? '•') ?></span><?= Html::encode($row['label']) ?></th><td><strong><?= (int)$row['total'] ?></strong></td><td><strong><?= (int)$row['active'] ?></strong><progress max="100" value="<?= Html::encode($row['activePercent']) ?>"><?= Html::encode($row['activePercent']) ?>%</progress></td><td><?= (int)$row['draft'] ?></td><td><?= (int)$row['archived'] ?></td><td><?= (int)$row['ai'] ?></td></tr><?php endforeach; ?></tbody><tfoot><tr><th><?= Html::encode(Yii::t('app', 'Grand total')) ?></th><td><strong><?= (int)$dashboard->contentSummary['total'] ?></strong></td><td><strong><?= (int)$dashboard->contentSummary['active'] ?></strong></td><td><?= (int)$dashboard->contentSummary['draft'] ?></td><td><?= (int)$dashboard->contentSummary['archived'] ?></td><td><?= (int)$dashboard->contentSummary['ai'] ?></td></tr></tfoot></table></div>
    </section>

    <section class="admin-panel" aria-labelledby="completion-title">
        <div class="admin-panel-heading"><div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Completion quality')) ?></span><h2 id="completion-title"><?= Html::encode(Yii::t('app', 'Completion rate and score by CEFR')) ?></h2></div><span class="admin-panel-note"><?= Html::encode(Yii::t('app', 'Each cell: completion rate · completed/total · average score')) ?></span></div>
        <div class="admin-table-wrap"><table class="admin-data-table admin-completion-table"><thead><tr><th><?= Html::encode(Yii::t('app', 'Skill')) ?></th><?php foreach (\common\models\SkillActivity::getLevels() as $level): ?><th><?= Html::encode($level) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($dashboard->completionBreakdown as $row): ?><tr data-skill="<?= Html::encode($row['skill']) ?>"><th><?= Html::encode($row['skillLabel']) ?></th><?php foreach ($row['levels'] as $level): ?><td><?php if ($level['attempts']): ?><strong><?= Html::encode(number_format($level['completionRate'], 1)) ?>%</strong><span><?= Html::encode(Yii::t('app', '{completed}/{attempts} · avg {average}', ['completed' => $level['completed'], 'attempts' => $level['attempts'], 'average' => $level['averageDisplay']])) ?></span><progress max="100" value="<?= Html::encode($level['completionRate']) ?>"><?= Html::encode($level['completionRate']) ?>%</progress><?php else: ?><span class="admin-no-data">—</span><?php endif; ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
    </section>

    <div class="admin-dashboard-grid admin-dashboard-grid-lists">
        <section class="admin-panel" aria-labelledby="recent-attempts-title">
            <div class="admin-panel-heading"><div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Learner activity')) ?></span><h2 id="recent-attempts-title"><?= Html::encode(Yii::t('app', 'Recent attempts')) ?></h2></div><?= Html::a(Yii::t('app', 'View all'), ['/skill-attempt/index'], ['class' => 'admin-view-all']) ?></div>
            <?php if ($dashboard->recentAttempts): ?>
                <div class="admin-list">
                    <?php foreach ($dashboard->recentAttempts as $attempt): ?>
                        <?php $learnerInitial = mb_strtoupper(mb_substr($attempt['learner'], 0, 1, 'UTF-8'), 'UTF-8'); ?>
                        <article class="admin-list-item">
                            <span class="admin-list-avatar" aria-hidden="true">
                                <span class="admin-list-avatar-fallback"><?= Html::encode($learnerInitial) ?></span>
                                <?php if ($attempt['avatar'] !== ''): ?>
                                    <?= Html::img(Url::to(['/site/avatar', 'id' => $attempt['learnerId']]), [
                                        'class' => 'admin-list-avatar-image',
                                        'alt' => '',
                                        'data-learner-avatar' => true,
                                    ]) ?>
                                <?php endif; ?>
                            </span>
                            <div><strong><?= Html::encode($attempt['learner']) ?></strong><span><b class="admin-skill-chip"><?= Html::encode($attempt['skill']) ?></b> · <?= Html::encode($attempt['level']) ?> · <?= Html::encode($attempt['course']) ?></span></div>
                            <div class="admin-list-meta"><strong><?= Html::encode($attempt['scoreDisplay']) ?></strong><span><?= Html::encode($attempt['time']) ?></span></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="admin-empty-state"><?= Html::encode(Yii::t('app', 'No learner attempts have been submitted yet.')) ?></div>
            <?php endif; ?>
        </section>

        <section class="admin-panel" aria-labelledby="recent-content-title">
            <div class="admin-panel-heading"><div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Content activity')) ?></span><h2 id="recent-content-title"><?= Html::encode(Yii::t('app', 'Recently added activities')) ?></h2></div><?= Html::a(Yii::t('app', 'View all'), ['/skill-activity/index'], ['class' => 'admin-view-all']) ?></div>
            <?php if ($dashboard->recentContent): ?><div class="admin-list"><?php foreach ($dashboard->recentContent as $activity): ?><article class="admin-list-item"><span class="admin-list-avatar is-content" aria-hidden="true"><?= Html::encode($skillIcons[$activity['skillKey']] ?? '●') ?></span><div><strong><?= Html::encode($activity['title']) ?></strong><span><?= Html::encode($activity['skill']) ?> · <?= Html::encode($activity['level']) ?> · <?= Html::encode($activity['topic']) ?></span></div><div class="admin-list-meta"><span class="admin-content-status is-<?= Html::encode($activity['status']) ?>"><?= Html::encode(Yii::t('app', $activity['status'])) ?></span><span><?= Html::encode($activity['time']) ?></span></div></article><?php endforeach; ?></div><?php else: ?><div class="admin-empty-state"><?= Html::encode(Yii::t('app', 'No four-skill activities are available.')) ?></div><?php endif; ?>
        </section>
    </div>
</div>
