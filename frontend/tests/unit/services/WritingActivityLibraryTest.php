<?php

namespace frontend\tests\unit\services;

use common\models\SkillActivity;
use common\services\WritingActivityLibrary;
use PHPUnit\Framework\TestCase;

class WritingActivityLibraryTest extends TestCase
{
    public function testLibraryContainsTenBalancedActivitiesPerTopicAndLevel()
    {
        $activities = WritingActivityLibrary::build();
        $this->assertCount(300, $activities);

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

        $this->assertCount(300, array_unique($titles));
        foreach (array_keys(SkillActivity::getPracticeTopics()) as $topic) {
            foreach (SkillActivity::getLevels() as $level) {
                $key = $topic . '|' . $level;
                $this->assertSame(10, $counts[$key] ?? 0);
                $this->assertSame(5, $modeCounts[$key . '|' . SkillActivity::TYPE_WRITING_SENTENCE] ?? 0);
                $this->assertSame(5, $modeCounts[$key . '|' . SkillActivity::TYPE_WRITING_PARAGRAPH] ?? 0);
            }
        }
    }

    public function testEveryActivityMeetsItsWritingProfile()
    {
        foreach (WritingActivityLibrary::build() as $activity) {
            $content = $activity['content'];
            $this->assertNotSame('', trim($content['reference_answer']));
            $this->assertNotEmpty($content['focus_words']);
            $this->assertLessThanOrEqual(6, count($content['focus_words']));

            $referenceWordCount = WritingActivityLibrary::wordCount($content['reference_answer']);
            $this->assertSame($referenceWordCount, $content['reference_word_count']);
            if ($activity['activity_type'] === SkillActivity::TYPE_WRITING_SENTENCE) {
                $this->assertNotSame('', trim($content['source_text']));
                $this->assertSame(
                    SkillActivity::WRITING_SENTENCE_WORD_LIMIT_MAX,
                    $content['word_limit_max']
                );
                $this->assertLessThanOrEqual(
                    SkillActivity::WRITING_SENTENCE_WORD_LIMIT_MAX,
                    $referenceWordCount
                );
            } else {
                list($minimum, $maximum) = SkillActivity::getWritingParagraphLimits($activity['level']);
                $this->assertNotSame('', trim($content['prompt']));
                $this->assertSame($minimum, $content['word_limit_min']);
                $this->assertSame($maximum, $content['word_limit_max']);
                $this->assertGreaterThanOrEqual($minimum, $referenceWordCount);
                $this->assertLessThanOrEqual($maximum, $referenceWordCount);
            }
        }
    }
}
