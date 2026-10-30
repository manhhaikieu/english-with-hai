<?php

namespace frontend\tests\unit\services;

use common\models\GrammarTopicProgress;
use PHPUnit\Framework\TestCase;

class GrammarTopicProgressTest extends TestCase
{
    public function testMasteredTopicBecomesDueAtScheduledTime()
    {
        $progress = $this->progress(GrammarTopicProgress::STATUS_MASTERED, 1000);

        $this->assertSame(GrammarTopicProgress::STATUS_MASTERED, $progress->getEffectiveStatus(999));
        $this->assertSame(GrammarTopicProgress::STATUS_REVIEW, $progress->getEffectiveStatus(1000));
    }

    public function testLearningTopicIsNotMarkedDuePrematurely()
    {
        $progress = $this->progress(GrammarTopicProgress::STATUS_LEARNING, 1000);

        $this->assertSame(GrammarTopicProgress::STATUS_LEARNING, $progress->getEffectiveStatus(1000));
    }

    private function progress(string $status, int $nextReviewAt): GrammarTopicProgress
    {
        return new class([
            'status' => $status,
            'next_review_at' => $nextReviewAt,
        ]) extends GrammarTopicProgress {
            public function attributes()
            {
                return ['status', 'next_review_at'];
            }
        };
    }
}
