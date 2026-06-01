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
    public const INTERVAL_LEVEL_1 = 300;         // 5 minutes
    public const INTERVAL_LEVEL_2 = 7200;        // 2 hours
    public const INTERVAL_LEVEL_3 = 43200;       // 12 hours
    public const INTERVAL_LEVEL_4 = 86400;       // 24 hours
    public const INTERVAL_LEVEL_5 = 604800;      // 7 days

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
     * @param int $currentLevel The user's current level for this word (1-5)
     * @param bool $isCorrect Whether the user answered correctly
     * @return array Contains 'level' and 'next_review_at'
     */
    public function calculateNextReview(int $currentLevel, bool $isCorrect): array
    {
        if ($isCorrect) {
            $nextLevel = min(5, $currentLevel + 1);
        } else {
            $nextLevel = 1;
        }

        $interval = $this->intervals[$nextLevel] ?? self::INTERVAL_LEVEL_1;
        $nextReviewAt = time() + $interval;

        return [
            'level' => $nextLevel,
            'next_review_at' => $nextReviewAt,
        ];
    }
}
