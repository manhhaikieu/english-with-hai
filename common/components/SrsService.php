<?php

namespace common\components;

use yii\base\Component;

/**
 * Spaced Repetition System (SRS) service component.
 * Calculates next review times and levels based on user responses.
 */
class SrsService extends Component
{
    // Interval periods in seconds
    public const INTERVAL_LEVEL_1 = 300;          // 5 minutes (for incorrect re-learn)
    public const INTERVAL_LEVEL_2 = 86400;        // 1 day
    public const INTERVAL_LEVEL_3 = 604800;       // 7 days
    public const INTERVAL_LEVEL_4 = 2592000;      // 30 days
    public const INTERVAL_LEVEL_5 = 15552000;     // 180 days

    /**
     * Map levels to their respective review intervals in seconds.
     * @var array
     */
    public array $intervals = [
        1 => self::INTERVAL_LEVEL_1,
        2 => self::INTERVAL_LEVEL_2,
        3 => self::INTERVAL_LEVEL_3,
        4 => self::INTERVAL_LEVEL_4,
        5 => self::INTERVAL_LEVEL_5,
    ];

    /**
     * Calculate the next review level and scheduled review timestamp.
     *
     * @param int  $currentLevel The user's current level for this word (1-5)
     * @param bool $isCorrect Whether the user answered correctly
     * @param bool $isFast Whether the user answered quickly
     * @return array Contains 'level' and 'next_review_at'
     */
    public function calculateNextReview(
        int   $currentLevel,
        bool  $isCorrect,
        bool  $isFast = true,
        float $easeFactor = 2.5,
        int   $previousIntervalDays = 0,
        int   $correctStreak = 0
    ): array {
        $currentLevel = max(1, min(5, $currentLevel));
        $easeFactor   = max(1.3, min(3.0, $easeFactor));

        if ($isCorrect) {
            $nextLevel = min(5, $currentLevel + 1);
            $correctStreak++;
            $easeFactor += $isFast ? 0.10 : -0.14;
            $easeFactor = max(1.3, min(3.0, $easeFactor));

            $baseInterval       = $this->intervals[$nextLevel] ?? self::INTERVAL_LEVEL_1;
            $adaptiveMultiplier = $easeFactor / 2.5;
            $interval           = (int)round($baseInterval * $adaptiveMultiplier);

            // Never shorten a successful interval for a word that is already established.
            if ($previousIntervalDays > 0) {
                $interval = max($interval, ($previousIntervalDays + 1) * 86400);
            }
        } else {
            // A lapse returns the word to the short relearning queue.
            $nextLevel     = 1;
            $correctStreak = 0;
            $easeFactor    = max(1.3, $easeFactor - 0.20);
            $interval      = self::INTERVAL_LEVEL_1;
        }

        $nextReviewAt = time() + $interval;

        return [
            'level'          => $nextLevel,
            'next_review_at' => $nextReviewAt,
            'interval_days'  => $interval >= 86400 ? (int)round($interval / 86400) : 0,
            'ease_factor'    => round($easeFactor, 2),
            'correct_streak' => $correctStreak,
        ];
    }
}
