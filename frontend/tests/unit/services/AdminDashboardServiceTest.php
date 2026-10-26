<?php

namespace frontend\tests\unit\services;

use backend\dto\AdminDashboardData;
use backend\services\AdminDashboardService;
use PHPUnit\Framework\TestCase;
use yii\caching\ArrayCache;
use yii\db\Connection;

class AdminDashboardServiceTest extends TestCase
{
    /** @var Connection */
    private $db;

    /** @var string */
    private $originalTimezone;

    /** @var int */
    private $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalTimezone = date_default_timezone_get();
        date_default_timezone_set('Asia/Ho_Chi_Minh');
        $this->now = strtotime('2026-10-26 12:00:00');
        $this->db = new Connection([
            'dsn' => 'sqlite::memory:',
            'schemaCache' => new ArrayCache(),
        ]);
        $this->db->open();
        $this->createSchema();
        $this->insertFixtures();
    }

    protected function tearDown(): void
    {
        $this->db->close();
        date_default_timezone_set($this->originalTimezone);
        parent::tearDown();
    }

    public function testDashboardAggregatesKpisAndChartData()
    {
        $dashboard = (new AdminDashboardService([
            'db' => $this->db,
            'now' => $this->now,
        ]))->getDashboardData();

        $this->assertInstanceOf(AdminDashboardData::class, $dashboard);
        $kpis = array_column($dashboard->kpis, null, 'key');
        $this->assertSame(2, $kpis['users']['value']);
        $this->assertSame(2, $kpis['active-seven-days']['value']);
        $this->assertSame(1, $kpis['courses']['value']);
        $this->assertSame(2, $kpis['activities']['value']);
        $this->assertSame(1, $kpis['attempts-today']['value']);
        $this->assertSame(3, $kpis['attempts-thirty-days']['value']);

        $this->assertCount(14, $dashboard->charts['attemptsByDay']);
        $this->assertSame(2, $dashboard->charts['attemptsSevenDayTotal']);
        $this->assertSame(3, $dashboard->charts['attemptsFourteenDayTotal']);
        $this->assertSame([
            'reading' => 1,
            'listening' => 0,
            'writing' => 1,
            'speaking' => 0,
        ], $dashboard->charts['attemptsSevenDayBySkill']);
        $this->assertSame([
            'reading' => 2,
            'listening' => 0,
            'writing' => 1,
            'speaking' => 0,
        ], $dashboard->charts['attemptsFourteenDayBySkill']);
        $this->assertSame('26/10', $dashboard->charts['attemptsByDay'][13]['label']);
        $this->assertSame(1, $dashboard->charts['attemptsByDay'][13]['value']);
        $this->assertSame(1, $dashboard->charts['attemptsByDay'][13]['skills']['reading']);

        $scores = array_column($dashboard->charts['averageScoreBySkill'], null, 'skill');
        $this->assertSame(70.0, $scores['reading']['average']);
        $this->assertSame(2, $scores['reading']['attempts']);
        $this->assertNull($scores['writing']['average']);
        $this->assertSame(2, $dashboard->contentSummary['total']);
        $this->assertSame(1, $dashboard->contentSummary['active']);
        $this->assertSame(1, $dashboard->contentSummary['ai']);
        $this->assertNotEmpty($dashboard->alerts);
    }

    public function testDashboardBuildsContentCompletionAndRecentLists()
    {
        $dashboard = (new AdminDashboardService([
            'db' => $this->db,
            'now' => $this->now,
        ]))->getDashboardData();

        $activities = array_column($dashboard->activityBreakdown, null, 'skill');
        $this->assertSame(1, $activities['reading']['active']);
        $this->assertSame(1, $activities['speaking']['draft']);

        $completion = array_column($dashboard->completionBreakdown, null, 'skill');
        $readingA1 = array_column($completion['reading']['levels'], null, 'level')['A1'];
        $writingB1 = array_column($completion['writing']['levels'], null, 'level')['B1'];
        $this->assertSame(2, $readingA1['attempts']);
        $this->assertSame(2, $readingA1['completed']);
        $this->assertSame(100.0, $readingA1['completionRate']);
        $this->assertSame(1, $writingB1['attempts']);
        $this->assertSame(0.0, $writingB1['completionRate']);

        $this->assertCount(3, $dashboard->recentAttempts);
        $this->assertSame('Lan', $dashboard->recentAttempts[0]['learner']);
        $this->assertSame(1, $dashboard->recentAttempts[0]['learnerId']);
        $this->assertSame('/uploads/avatars/lan.png', $dashboard->recentAttempts[0]['avatar']);
        $this->assertSame('80/100', $dashboard->recentAttempts[0]['scoreDisplay']);
        $this->assertCount(2, $dashboard->recentContent);
        $this->assertSame('Introduce yourself', $dashboard->recentContent[0]['title']);
    }

    public function testDashboardHandlesAnUnconfiguredAiService()
    {
        $dashboard = (new AdminDashboardService([
            'db' => $this->db,
            'now' => $this->now,
        ]))->getDashboardData();

        $this->assertSame('disabled', $dashboard->aiStatus['state']);
        $this->assertFalse($dashboard->aiStatus['live']);
        $this->assertFalse($dashboard->aiStatus['ready']);
        $this->assertSame([], $dashboard->aiStatus['skills']);
        $this->assertSame('26/10/2026 12:00', $dashboard->aiStatus['checkedAt']);
    }

    private function createSchema()
    {
        $schema = $this->db->schema;
        $this->db->createCommand()->createTable('user', [
            'id' => $schema->createColumnSchemaBuilder('pk'),
            'username' => $schema->createColumnSchemaBuilder('string')->notNull(),
            'avatar' => $schema->createColumnSchemaBuilder('string'),
        ])->execute();
        $this->db->createCommand()->createTable('course', [
            'id' => $schema->createColumnSchemaBuilder('pk'),
            'title' => $schema->createColumnSchemaBuilder('string')->notNull(),
        ])->execute();
        $this->db->createCommand()->createTable('user_course', [
            'id' => $schema->createColumnSchemaBuilder('pk'),
            'user_id' => $schema->createColumnSchemaBuilder('integer')->notNull(),
            'course_id' => $schema->createColumnSchemaBuilder('integer')->notNull(),
        ])->execute();
        $this->db->createCommand()->createTable('skill_activity', [
            'id' => $schema->createColumnSchemaBuilder('pk'),
            'skill' => $schema->createColumnSchemaBuilder('string')->notNull(),
            'level' => $schema->createColumnSchemaBuilder('string')->notNull(),
            'topic' => $schema->createColumnSchemaBuilder('string')->notNull(),
            'status' => $schema->createColumnSchemaBuilder('string')->notNull(),
            'source' => $schema->createColumnSchemaBuilder('string')->notNull(),
            'content_json' => $schema->createColumnSchemaBuilder('text')->notNull(),
            'created_at' => $schema->createColumnSchemaBuilder('integer')->notNull(),
        ])->execute();
        $this->db->createCommand()->createTable('skill_attempt', [
            'id' => $schema->createColumnSchemaBuilder('pk'),
            'user_id' => $schema->createColumnSchemaBuilder('integer')->notNull(),
            'course_id' => $schema->createColumnSchemaBuilder('integer')->notNull(),
            'activity_id' => $schema->createColumnSchemaBuilder('integer')->notNull(),
            'skill' => $schema->createColumnSchemaBuilder('string')->notNull(),
            'level' => $schema->createColumnSchemaBuilder('string')->notNull(),
            'score' => $schema->createColumnSchemaBuilder('integer'),
            'completed_at' => $schema->createColumnSchemaBuilder('integer'),
            'created_at' => $schema->createColumnSchemaBuilder('integer')->notNull(),
        ])->execute();
        $this->db->createCommand()->createTable('skill_progress', [
            'id' => $schema->createColumnSchemaBuilder('pk'),
            'user_id' => $schema->createColumnSchemaBuilder('integer')->notNull(),
            'skill' => $schema->createColumnSchemaBuilder('string')->notNull(),
            'level' => $schema->createColumnSchemaBuilder('string')->notNull(),
        ])->execute();
    }

    private function insertFixtures()
    {
        $this->db->createCommand()->batchInsert('user', ['id', 'username', 'avatar'], [
            [1, 'Lan', '/uploads/avatars/lan.png'],
            [2, 'Minh', null],
        ])->execute();
        $this->db->createCommand()->insert('course', ['id' => 1, 'title' => 'English Basics'])->execute();
        $this->db->createCommand()->batchInsert('user_course', ['id', 'user_id', 'course_id'], [
            [1, 1, 1],
            [2, 2, 1],
        ])->execute();
        $this->db->createCommand()->batchInsert('skill_activity', [
            'id', 'skill', 'level', 'topic', 'status', 'source', 'content_json', 'created_at',
        ], [
            [1, 'reading', 'A1', 'Daily Life', 'active', 'manual', '{"title":"A morning routine"}', $this->now - 100],
            [2, 'speaking', 'A1', 'Daily Life', 'draft', 'ai', '{"title":"Introduce yourself"}', $this->now - 50],
        ])->execute();
        $this->db->createCommand()->batchInsert('skill_attempt', [
            'id', 'user_id', 'course_id', 'activity_id', 'skill', 'level', 'score', 'completed_at', 'created_at',
        ], [
            [1, 1, 1, 1, 'reading', 'A1', 80, $this->now - 60, $this->now - 60],
            [2, 2, 1, 2, 'writing', 'B1', null, null, $this->now - 2 * 86400],
            [3, 1, 1, 1, 'reading', 'A1', 60, $this->now - 10 * 86400, $this->now - 10 * 86400],
        ])->execute();
        $this->db->createCommand()->batchInsert('skill_progress', ['id', 'user_id', 'skill', 'level'], [
            [1, 1, 'reading', 'A1'],
            [2, 2, 'writing', 'B1'],
        ])->execute();
    }
}
