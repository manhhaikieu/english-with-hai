<?php

namespace frontend\tests\unit\services;

use common\models\SkillActivity;
use common\services\SpeakingActivityLibrary;
use PHPUnit\Framework\TestCase;

class SpeakingActivityLibraryTest extends TestCase
{
    public function testLibraryContainsTenBalancedActivitiesPerTopicAndLevel()
    {
        $activities = SpeakingActivityLibrary::build();
        $this->assertCount(360, $activities);

        $counts = [];
        $modeCounts = [];
        $titles = [];
        foreach ($activities as $activity) {
            $key = $activity['topic'] . '|' . $activity['level'];
            $counts[$key] = ($counts[$key] ?? 0) + 1;
            $modeKey = $key . '|' . $activity['activity_type'];
            $modeCounts[$modeKey] = ($modeCounts[$modeKey] ?? 0) + 1;
            $titles[] = $activity['content']['title'];
        }

        $this->assertCount(360, array_unique($titles));
        foreach (array_keys(SkillActivity::getPracticeTopics()) as $topic) {
            foreach (SkillActivity::getLevels() as $level) {
                $key = $topic . '|' . $level;
                $this->assertSame(10, $counts[$key] ?? 0);
                $this->assertSame(3, $modeCounts[$key . '|' . SkillActivity::TYPE_SPEAKING_READ_ALOUD] ?? 0);
                $this->assertSame(4, $modeCounts[$key . '|' . SkillActivity::TYPE_SPEAKING_SHORT_ANSWER] ?? 0);
                $this->assertSame(3, $modeCounts[$key . '|' . SkillActivity::TYPE_SPEAKING_ROLE_PLAY] ?? 0);
            }
        }
    }

    public function testEveryActivityMeetsItsSpeakingProfile()
    {
        $targetSeconds = ['A1' => 30, 'A2' => 40, 'B1' => 60, 'B2' => 75, 'C1' => 90, 'C2' => 105];
        foreach (SpeakingActivityLibrary::build() as $activity) {
            $content = $activity['content'];
            $this->assertSame($targetSeconds[$activity['level']], $content['target_seconds']);
            $this->assertNotSame('', trim($content['instruction']));
            $this->assertNotSame('', trim($content['prompt']));
            $this->assertNotSame('', trim($content['reference_answer']));
            $this->assertNotEmpty($content['focus_words']);
            $this->assertLessThanOrEqual(6, count($content['focus_words']));
            $this->assertSame(
                SpeakingActivityLibrary::wordCount($content['reference_answer']),
                $content['reference_word_count']
            );

            list($minimum, $maximum) = $content['recommended_response_words'];
            $this->assertGreaterThanOrEqual($minimum, $content['reference_word_count']);
            $this->assertLessThanOrEqual($maximum, $content['reference_word_count']);
            if ($activity['activity_type'] === SkillActivity::TYPE_SPEAKING_READ_ALOUD) {
                $this->assertSame($content['source_text'], $content['reference_answer']);
            } else {
                $this->assertArrayNotHasKey('source_text', $content);
            }
        }
    }
}
