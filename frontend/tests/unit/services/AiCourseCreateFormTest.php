<?php

namespace frontend\tests\unit\services;

use backend\models\AiCourseCreateForm;
use PHPUnit\Framework\TestCase;

class AiCourseCreateFormTest extends TestCase
{
    public function testAcceptsSupportedCourseTargets(): void
    {
        $model = new AiCourseCreateForm([
            'topic' => 'Cuộc sống hằng ngày',
            'level' => 'A2-C2',
            'word_count' => 1000,
        ]);

        $this->assertTrue($model->validate(), json_encode($model->getErrors()));
    }

    public function testRejectsInvalidLevelAndOversizedCourse(): void
    {
        $model = new AiCourseCreateForm([
            'topic' => 'Travel',
            'level' => 'Z9',
            'word_count' => 1001,
        ]);

        $this->assertFalse($model->validate());
        $this->assertArrayHasKey('level', $model->getErrors());
        $this->assertArrayHasKey('word_count', $model->getErrors());
    }
}
