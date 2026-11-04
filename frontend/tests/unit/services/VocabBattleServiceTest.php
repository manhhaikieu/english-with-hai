<?php

namespace frontend\tests\unit\services;

use frontend\services\VocabBattleService;
use PHPUnit\Framework\TestCase;

class VocabBattleServiceTest extends TestCase
{
    public function testCorrectAnswerWinsOneRound(): void
    {
        $this->assertSame(1, VocabBattleService::scoreAnswer(true, 0));
        $this->assertSame(1, VocabBattleService::scoreAnswer(true, 19000));
        $this->assertSame(0, VocabBattleService::scoreAnswer(false, 0));
    }

    public function testEloTransfersEqualRatingPointsSymmetrically(): void
    {
        $this->assertSame([1016, 984], VocabBattleService::eloRatings(1000, 1000, 1.0));
        $this->assertSame([1000, 1000], VocabBattleService::eloRatings(1000, 1000, 0.5));
        $this->assertSame([984, 1016], VocabBattleService::eloRatings(1000, 1000, 0.0));
    }

    public function testRatingNeverFallsBelowFloor(): void
    {
        list($loser) = VocabBattleService::eloRatings(100, 2400, 0.0);
        $this->assertSame(100, $loser);
    }
}
