<?php

namespace frontend\tests\unit\services;

use common\models\SkillActivity;
use common\services\ListeningActivityLibrary;
use PHPUnit\Framework\TestCase;

class ListeningActivityLibraryTest extends TestCase
{
    public function testLibraryContainsTenActivitiesPerTopicAndLevel()
    {
        $activities = ListeningActivityLibrary::build();
        $this->assertCount(360, $activities);

        $counts = [];
        $titles = [];
        $transcripts = [];
        foreach ($activities as $activity) {
            $key = $activity['topic'] . '|' . $activity['level'];
            $counts[$key] = ($counts[$key] ?? 0) + 1;
            $titles[] = $activity['content']['title'];
            $transcripts[] = $activity['content']['transcript'];
        }

        $this->assertCount(360, array_unique($titles));
        $this->assertCount(300, array_unique($transcripts));
        foreach (array_keys(SkillActivity::getPracticeTopics()) as $topic) {
            foreach (SkillActivity::getLevels() as $level) {
                $this->assertSame(10, $counts[$topic . '|' . $level] ?? 0);
            }
        }
    }

    public function testEveryTranscriptMeetsItsLevelProfile()
    {
        $ranges = [
            'A1' => [60, 100, 3, 0.75],
            'A2' => [100, 145, 3, 0.75],
            'B1' => [170, 230, 4, 1.0],
            'B2' => [230, 310, 4, 1.0],
            'C1' => [340, 450, 5, 1.25],
            'C2' => [340, 480, 5, 1.35],
        ];

        foreach (ListeningActivityLibrary::build() as $activity) {
            $level = $activity['level'];
            $content = $activity['content'];
            $wordCount = ListeningActivityLibrary::wordCount($content['transcript']);
            list($minimum, $maximum, $questionCount, $speechRate) = $ranges[$level];

            $this->assertGreaterThanOrEqual($minimum, $wordCount);
            $this->assertLessThanOrEqual($maximum, $wordCount);
            $this->assertSame($wordCount, $content['word_count']);
            $this->assertCount($questionCount, $content['questions']);
            $this->assertSame($speechRate, $content['speech_rate']);
            $this->assertGreaterThan(0, $content['estimated_duration_seconds']);

            foreach ($content['questions'] as $question) {
                $this->assertContains($question['answer'], $question['options']);
                $this->assertNotSame('', trim($question['explanation']));
            }
        }
    }
}
