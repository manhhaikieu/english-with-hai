<?php

namespace common\components;

use yii\base\Component;

/**
 * Forgetting-curve spaced repetition based on R = exp(-t / S).
 * Stability (S) and intervals are expressed in days.
 */
class SrsService extends Component
{
    public const TARGET_RETRIEVABILITY = 0.85;
    public const INITIAL_STABILITY_DAYS = 1.0;
    public const RELEARNING_INTERVAL_DAYS = 0.02;
    public const SECONDS_PER_DAY = 86400;
    public const FAST_RESPONSE_MS = 3000;
    public const NORMAL_RESPONSE_MS = 8000;
    public const SLOW_RESPONSE_MS = 15000;

    /** @var array<int, float> Stability multiplier for a correct answer at each current level. */
    public array $stabilityMultipliers = [
        1 => 2.0,
        2 => 2.5,
        3 => 3.0,
        4 => 4.0,
        5 => 4.0,
    ];

    /**
     * Calculates the next memory state and review time.
     *
     * Response time and recent performance adjust the stability multiplier
     * within conservative bounds. They never bypass the five-level rules.
     */
    public function calculateNextReview(
        int $currentLevel,
        float $currentStability,
        bool $isCorrect,
        ?int $responseTimeMs = null,
        int $correctStreak = 0,
        ?int $reviewedAt = null,
        int $lapseCount = 0,
        ?bool $isFastForActivity = null
    ): array {
        $currentLevel = max(1, min(5, $currentLevel));
        $currentStability = max(0.000001, $currentStability);
        $reviewedAt = $reviewedAt ?? time();

        if ($isCorrect) {
            $nextLevel = min(5, $currentLevel + 1);
            $baseMultiplier = $this->stabilityMultipliers[$currentLevel] ?? 2.0;
            $responseFactor = $this->responseFactor($responseTimeMs, $isFastForActivity);
            $historyFactor = $this->historyFactor($correctStreak, $lapseCount);
            $effectiveMultiplier = $baseMultiplier * $responseFactor * $historyFactor;
            $effectiveMultiplier = max(
                $baseMultiplier * 0.75,
                min($baseMultiplier * 1.25, $effectiveMultiplier)
            );
            $newStability = $currentStability * $effectiveMultiplier;
            $nextIntervalDays = $this->intervalForStability($newStability);
            $correctStreak++;
        } else {
            $nextLevel = 1;
            $nextIntervalDays = self::RELEARNING_INTERVAL_DAYS;
            // Keep S consistent with the 30-minute relearning interval at the
            // same retrievability threshold.
            $newStability = $this->stabilityForInterval($nextIntervalDays);
            $correctStreak = 0;
            $responseFactor = 1.0;
            $historyFactor = 1.0;
            $effectiveMultiplier = 0.0;
        }

        $intervalSeconds = max(1, (int)round($nextIntervalDays * self::SECONDS_PER_DAY));

        return [
            'level' => $nextLevel,
            'memory_stability' => round($newStability, 6),
            'target_retrievability' => self::TARGET_RETRIEVABILITY,
            'next_interval_days' => round($nextIntervalDays, 6),
            // Retained for compatibility with existing reports.
            'interval_days' => (int)round($nextIntervalDays),
            'next_review_at' => $reviewedAt + $intervalSeconds,
            'correct_streak' => $correctStreak,
            'response_time_ms' => $responseTimeMs,
            'response_factor' => round($responseFactor, 4),
            'history_factor' => round($historyFactor, 4),
            'effective_multiplier' => round($effectiveMultiplier, 4),
        ];
    }

    /**
     * A quick correct recall is stronger evidence than a hesitant one.
     * The adjustment stays between 0.85 and 1.10 so timing can refine, but
     * never dominate, the level-based multiplier.
     */
    public function responseFactor(?int $responseTimeMs, ?bool $isFastForActivity = null): float
    {
        if ($responseTimeMs === null) {
            return 1.0;
        }

        $responseTimeMs = max(0, $responseTimeMs);
        if ($responseTimeMs <= self::FAST_RESPONSE_MS) {
            $factor = 1.10;
        } elseif ($responseTimeMs <= self::NORMAL_RESPONSE_MS) {
            $factor = $this->interpolate(
                $responseTimeMs,
                self::FAST_RESPONSE_MS,
                self::NORMAL_RESPONSE_MS,
                1.10,
                1.00
            );
        } elseif ($responseTimeMs <= self::SLOW_RESPONSE_MS) {
            $factor = $this->interpolate(
                $responseTimeMs,
                self::NORMAL_RESPONSE_MS,
                self::SLOW_RESPONSE_MS,
                1.00,
                0.90
            );
        } else {
            $factor = 0.85;
        }

        // The UI uses an activity-specific threshold (for example, typing is
        // allowed longer than multiple choice). Preserve that context while
        // retaining the exact millisecond measurement for fine adjustment.
        if ($isFastForActivity === true) {
            return max(1.02, $factor);
        }
        if ($isFastForActivity === false) {
            return min(0.98, $factor);
        }

        return $factor;
    }

    /**
     * Reward a stable correct streak and conservatively discount repeated
     * lapses. Both inputs are capped so old history cannot dominate forever.
     */
    public function historyFactor(int $correctStreak, int $lapseCount): float
    {
        $streakBonus = min(5, max(0, $correctStreak)) * 0.02;
        $lapsePenalty = min(5, max(0, $lapseCount)) * 0.03;

        return max(0.85, min(1.10, 1.0 + $streakBonus - $lapsePenalty));
    }

    /** R = exp(-t / S). */
    public function calculateRetrievability(float $stabilityDays, float $elapsedDays): float
    {
        $stabilityDays = max(0.000001, $stabilityDays);
        $elapsedDays = max(0.0, $elapsedDays);

        return exp(-$elapsedDays / $stabilityDays);
    }

    /** t = -S * ln(R_target). */
    public function intervalForStability(
        float $stabilityDays,
        float $targetRetrievability = self::TARGET_RETRIEVABILITY
    ): float {
        $stabilityDays = max(0.000001, $stabilityDays);
        $targetRetrievability = max(0.01, min(0.99, $targetRetrievability));

        return -$stabilityDays * log($targetRetrievability);
    }

    public function stabilityForInterval(
        float $intervalDays,
        float $targetRetrievability = self::TARGET_RETRIEVABILITY
    ): float {
        $intervalDays = max(0.000001, $intervalDays);
        $targetRetrievability = max(0.01, min(0.99, $targetRetrievability));

        return $intervalDays / -log($targetRetrievability);
    }

    public function isDue(?int $nextReviewAt, ?int $at = null): bool
    {
        return $nextReviewAt !== null && $nextReviewAt <= ($at ?? time());
    }

    private function interpolate(
        int $value,
        int $start,
        int $end,
        float $startFactor,
        float $endFactor
    ): float {
        $ratio = ($value - $start) / ($end - $start);

        return $startFactor + (($endFactor - $startFactor) * $ratio);
    }
}
