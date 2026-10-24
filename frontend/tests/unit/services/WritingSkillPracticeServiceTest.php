<?php

namespace frontend\tests\unit\services;

use common\components\WritingFeedbackService;
use common\components\WritingEvaluationService;
use common\models\SkillActivity;
use common\models\SkillAttempt;
use frontend\services\WritingHintService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

class WritingSkillPracticeServiceTest extends TestCase
{
    public function testPerfectWritingHasNoImprovementFeedback()
    {
        $sentence = 'I usually drink a glass of water in the morning.';
        $result = (new WritingFeedbackService())->evaluate($sentence, $sentence);

        $this->assertSame(SkillAttempt::MAX_SCORE, $result['score']);
        $this->assertSame([], $result['improvements']);
    }

    public function testLocalizedFeedbackMapsToStableErrorCodes()
    {
        $result = (new WritingEvaluationService())->evaluate(
            '',
            'I drink water every morning.',
            'i drink water every morning'
        );
        $codes = array_column($result['improvementDetails'], 'code');

        $this->assertContains(WritingEvaluationService::ERROR_CAPITALIZATION, $codes);
        $this->assertContains(WritingEvaluationService::ERROR_PUNCTUATION, $codes);
    }

    public function testProgressiveHintNeverReturnsCompleteReferenceAnswer()
    {
        $activity = (new ReflectionClass(SkillActivity::class))->newInstanceWithoutConstructor();
        $attributes = new ReflectionProperty(\yii\db\BaseActiveRecord::class, '_attributes');
        $attributes->setAccessible(true);
        $attributes->setValue($activity, [
            'activity_type' => SkillActivity::TYPE_WRITING_PARAGRAPH,
            'level' => 'A1',
        ]);
        $content = [
            'focus_words' => ['usually', 'weekend', 'because'],
            'reference_answer' => 'At the weekend, I usually spend time with my family.',
            'word_limit_min' => SkillActivity::getWritingParagraphLimits('A1')[0],
            'word_limit_max' => SkillActivity::getWritingParagraphLimits('A1')[1],
        ];
        $service = new WritingHintService();

        $levelOne = $service->buildLocalHint(
            $activity,
            $content,
            SkillActivity::WRITING_HINT_MIN_LEVEL
        );
        $levelThree = $service->buildLocalHint(
            $activity,
            $content,
            SkillActivity::WRITING_HINT_MAX_LEVEL
        );

        $this->assertStringContainsString('usually', $levelOne);
        $this->assertStringContainsString('…', $levelThree);
        $this->assertStringNotContainsString($content['reference_answer'], $levelThree);
    }
}
