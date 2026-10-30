<?php

namespace frontend\tests\unit\services;

use common\components\SrsService;
use PHPUnit\Framework\TestCase;

class SrsServiceTest extends TestCase
{
    public function testThreeConsecutiveCorrectAnswersIncreaseLevelAndStability(): void
    {
        $service = new SrsService();
        $level = 1;
        $stability = SrsService::INITIAL_STABILITY_DAYS;
        $streak = 0;
        $reviewedAt = 1_700_000_000;

        foreach ([2.0, 5.1, 15.912] as $index => $expectedStability) {
            $result = $service->calculateNextReview(
                $level,
                $stability,
                true,
                null,
                $streak,
                $reviewedAt
            );
            $level = $result['level'];
            $stability = $result['memory_stability'];
            $streak = $result['correct_streak'];

            $this->assertSame($index + 2, $level);
            $this->assertEqualsWithDelta($expectedStability, $stability, 0.000001);
            $this->assertEqualsWithDelta(
                SrsService::TARGET_RETRIEVABILITY,
                $service->calculateRetrievability($stability, $result['next_interval_days']),
                0.000001
            );
        }
    }

    public function testIncorrectLevelFourAnswerResetsToRelearningQueue(): void
    {
        $service = new SrsService();
        $reviewedAt = 1_700_000_000;
        $result = $service->calculateNextReview(4, 30.0, false, 12000, 6, $reviewedAt);

        $this->assertSame(1, $result['level']);
        $this->assertSame(0, $result['correct_streak']);
        $this->assertEqualsWithDelta(0.02, $result['next_interval_days'], 0.000001);
        $this->assertSame($reviewedAt + 1728, $result['next_review_at']);
        $this->assertEqualsWithDelta(
            SrsService::TARGET_RETRIEVABILITY,
            $service->calculateRetrievability(
                $result['memory_stability'],
                $result['next_interval_days']
            ),
            0.000001
        );
    }

    public function testIsDueUsesExactReviewTimestamp(): void
    {
        $service = new SrsService();

        $this->assertFalse($service->isDue(null, 1000));
        $this->assertFalse($service->isDue(1001, 1000));
        $this->assertTrue($service->isDue(1000, 1000));
        $this->assertTrue($service->isDue(999, 1000));
    }

    public function testResponseTimePersonalizesCorrectRecallWithinSafeBounds(): void
    {
        $service = new SrsService();
        $reviewedAt = 1_700_000_000;

        $fast = $service->calculateNextReview(2, 5.0, true, 2000, 0, $reviewedAt, 0);
        $normal = $service->calculateNextReview(2, 5.0, true, 8000, 0, $reviewedAt, 0);
        $slow = $service->calculateNextReview(2, 5.0, true, 20000, 0, $reviewedAt, 0);

        $this->assertGreaterThan($normal['memory_stability'], $fast['memory_stability']);
        $this->assertGreaterThan($slow['memory_stability'], $normal['memory_stability']);
        $this->assertEqualsWithDelta(1.10, $fast['response_factor'], 0.0001);
        $this->assertEqualsWithDelta(1.00, $normal['response_factor'], 0.0001);
        $this->assertEqualsWithDelta(0.85, $slow['response_factor'], 0.0001);
    }

    public function testCorrectHistoryBoostsAndLapsesReduceStabilityGrowth(): void
    {
        $service = new SrsService();
        $reviewedAt = 1_700_000_000;

        $stable = $service->calculateNextReview(3, 10.0, true, 8000, 5, $reviewedAt, 0);
        $neutral = $service->calculateNextReview(3, 10.0, true, 8000, 0, $reviewedAt, 0);
        $lapsed = $service->calculateNextReview(3, 10.0, true, 8000, 0, $reviewedAt, 5);

        $this->assertGreaterThan($neutral['memory_stability'], $stable['memory_stability']);
        $this->assertGreaterThan($lapsed['memory_stability'], $neutral['memory_stability']);
        $this->assertEqualsWithDelta(1.10, $stable['history_factor'], 0.0001);
        $this->assertEqualsWithDelta(0.85, $lapsed['history_factor'], 0.0001);
    }

    public function testActivitySpecificSpeedPreventsTypingFromBeingPenalizedUnfairly(): void
    {
        $service = new SrsService();

        $fastTyping = $service->responseFactor(10000, true);
        $slowChoice = $service->responseFactor(10000, false);

        $this->assertGreaterThan($slowChoice, $fastTyping);
        $this->assertGreaterThanOrEqual(1.02, $fastTyping);
        $this->assertLessThanOrEqual(0.98, $slowChoice);
    }
}
