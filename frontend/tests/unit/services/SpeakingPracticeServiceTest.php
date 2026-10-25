<?php

namespace frontend\tests\unit\services;

use frontend\models\form\SpeakingAttemptForm;
use frontend\services\SpeakingPracticeService;
use PHPUnit\Framework\TestCase;

class SpeakingPracticeServiceTest extends TestCase
{
    public function testManualTranscriptCanBeConfirmedWithoutRecording()
    {
        $form = new SpeakingAttemptForm([
            'course_id' => 1,
            'activity_id' => 2,
            'transcript' => 'I live in Hanoi and I enjoy reading.',
            'transcript_confirmed' => 1,
            'recording_duration_seconds' => 30,
            'recording_source' => 'manual',
            'retain_audio' => 0,
        ]);

        $this->assertTrue($form->validate(), print_r($form->getErrors(), true));
    }

    public function testRetainingAudioRequiresARecordingUpload()
    {
        $form = new SpeakingAttemptForm([
            'course_id' => 1,
            'activity_id' => 2,
            'transcript' => 'I live in Hanoi.',
            'transcript_confirmed' => 1,
            'recording_duration_seconds' => 12,
            'recording_source' => 'recorded',
            'retain_audio' => 1,
        ]);

        $this->assertFalse($form->validate());
        $this->assertTrue($form->hasErrors('recording_audio'));
    }

    public function testSpeakingEvaluationNormalizesRubricAndFluencyMetadata()
    {
        $result = (new SpeakingPracticeService())->normalizeEvaluation([
            'score' => 82,
            'scores' => [
                'content' => 35,
                'grammar' => 21,
                'vocabulary' => 16,
            ],
            'fluency_proxy' => [
                'score' => 10,
                'words_per_minute' => 84,
                'word_count' => 28,
                'filler_count' => 1,
                'duration_seconds' => 20,
            ],
            'strengths' => [
                ['category' => 'content', 'message' => 'Bạn trả lời đúng trọng tâm.'],
            ],
            'improvements' => [],
        ], 'I live in Hanoi.');

        $this->assertTrue($result['evaluationAvailable']);
        $this->assertSame('is-strong', $result['scoreClass']);
        $this->assertSame(10, $result['rubric'][3]['score']);
        $this->assertSame(84, $result['fluency']['wordsPerMinute']);
        $this->assertCount(1, $result['strengths']);
    }
}
