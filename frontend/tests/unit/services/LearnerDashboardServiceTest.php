<?php

namespace frontend\tests\unit\services;

use common\models\LearnerSkillProfile;
use frontend\services\LearnerDashboardService;
use PHPUnit\Framework\TestCase;

class LearnerDashboardServiceTest extends TestCase
{
    public function testMetricsAggregateScoresAndCompletion()
    {
        $metrics = (new LearnerDashboardService())->calculateMetrics([
            ['score' => 50, 'completed_at' => 100, 'created_at' => 100],
            ['score' => 70, 'completed_at' => 200, 'created_at' => 200],
            ['score' => null, 'completed_at' => null, 'created_at' => 300],
        ]);

        $this->assertSame(3, $metrics['attempt_count']);
        $this->assertSame(2, $metrics['scored_attempt_count']);
        $this->assertSame(2, $metrics['completed_count']);
        $this->assertSame(60.0, $metrics['average_score']);
        $this->assertSame(70, $metrics['last_score']);
        $this->assertSame(LearnerSkillProfile::STATE_BUILDING, $metrics['proficiency_state']);
    }

    public function testRecentAverageProducesPositiveTrend()
    {
        $attempts = [
            ['score' => 20, 'completed_at' => 1, 'created_at' => 1],
            ['score' => 90, 'completed_at' => 2, 'created_at' => 2],
            ['score' => 90, 'completed_at' => 3, 'created_at' => 3],
            ['score' => 90, 'completed_at' => 4, 'created_at' => 4],
            ['score' => 90, 'completed_at' => 5, 'created_at' => 5],
            ['score' => 90, 'completed_at' => 6, 'created_at' => 6],
        ];
        $metrics = (new LearnerDashboardService())->calculateMetrics($attempts);

        $this->assertSame(78.33, $metrics['average_score']);
        $this->assertSame(90.0, $metrics['recent_average_score']);
        $this->assertSame(11.67, $metrics['trend']);
    }

    public function testUnscoredAttemptKeepsNewState()
    {
        $metrics = (new LearnerDashboardService())->calculateMetrics([
            ['score' => null, 'completed_at' => null, 'created_at' => 100],
        ]);

        $this->assertNull($metrics['average_score']);
        $this->assertNull($metrics['last_score']);
        $this->assertSame(LearnerSkillProfile::STATE_NEW, $metrics['proficiency_state']);
    }
}
