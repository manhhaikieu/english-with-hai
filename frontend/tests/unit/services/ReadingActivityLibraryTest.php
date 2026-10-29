<?php

namespace frontend\tests\unit\services;

use common\models\SkillActivity;
use common\services\ReadingActivityLibrary;
use PHPUnit\Framework\TestCase;

class ReadingActivityLibraryTest extends TestCase
{
    public function testLibraryContainsTenActivitiesPerTopicAndLevel()
    {
        $activities = ReadingActivityLibrary::build();
        $this->assertCount(360, $activities);

        $counts = [];
        foreach ($activities as $activity) {
            $key = $activity['topic'] . '|' . $activity['level'];
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        foreach (array_keys(SkillActivity::getPracticeTopics()) as $topic) {
            foreach (SkillActivity::getLevels() as $level) {
                $this->assertSame(10, $counts[$topic . '|' . $level] ?? 0);
            }
        }
    }

    public function testEveryPassageMeetsItsLevelProfile()
    {
        foreach (ReadingActivityLibrary::build() as $activity) {
            $level = $activity['level'];
            $content = $activity['content'];
            $wordCount = ReadingActivityLibrary::wordCount($content['passage']);

            if (in_array($level, ['A1', 'A2'], true)) {
                $this->assertGreaterThanOrEqual(100, $wordCount);
                $this->assertLessThanOrEqual(200, $wordCount);
                $this->assertCount(3, $content['questions']);
            } elseif (in_array($level, ['B1', 'B2'], true)) {
                $this->assertGreaterThanOrEqual(300, $wordCount);
                $this->assertLessThanOrEqual(500, $wordCount);
                $this->assertCount(4, $content['questions']);
                $this->assertStringContainsString('carried out', $content['passage']);
                $this->assertStringContainsString('a step in the right direction', $content['passage']);
            } else {
                $this->assertGreaterThanOrEqual(600, $wordCount);
                $this->assertLessThanOrEqual(850, $wordCount);
                $this->assertCount(5, $content['questions']);
                $this->assertStringContainsString('a compass rather than a map', $content['passage']);
                $this->assertStringContainsString('An inference follows', $content['passage']);
            }

            foreach ($content['questions'] as $question) {
                $this->assertContains($question['answer'], $question['options']);
                $this->assertNotSame('', trim($question['explanation']));
            }
        }
    }
}
