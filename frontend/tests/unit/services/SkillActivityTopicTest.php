<?php

namespace frontend\tests\unit\services;

use common\models\SkillActivity;
use PHPUnit\Framework\TestCase;

class SkillActivityTopicTest extends TestCase
{
    public function testPracticeTopicTaxonomyContainsSixStableCategories()
    {
        $topics = SkillActivity::getPracticeTopics();

        $this->assertCount(6, $topics);
        $this->assertSame('Daily Life', $topics[SkillActivity::TOPIC_DAILY_LIFE]);
        $this->assertSame('Culture & Society', $topics[SkillActivity::TOPIC_CULTURE_SOCIETY]);
    }

    public function testLegacyCourseTopicIsClassifiedFromActivityContent()
    {
        $content = json_encode([
            'title' => 'Tác động của Đô thị hóa',
            'passage' => 'Urbanization reshapes society as populations migrate to cities.',
        ], JSON_UNESCAPED_UNICODE);

        $this->assertSame(
            SkillActivity::TOPIC_CULTURE_SOCIETY,
            SkillActivity::normalizePracticeTopic('1000 Từ vựng cơ bản', $content)
        );
    }

    public function testUnknownPersonalTopicFallsBackToDailyLife()
    {
        $this->assertSame(
            SkillActivity::TOPIC_DAILY_LIFE,
            SkillActivity::normalizePracticeTopic('About yourself')
        );
    }
}
