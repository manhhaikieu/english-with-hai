<?php

namespace frontend\tests\unit\services;

use backend\models\SkillActivityForm;
use backend\models\SkillActivityGenerateForm;
use common\models\SkillActivity;
use PHPUnit\Framework\TestCase;

class SkillActivityFormTest extends TestCase
{
    public function testBuildsStructuredReadingContentWithoutRawJson()
    {
        $form = new SkillActivityForm([
            'skill' => SkillActivity::SKILL_READING,
            'title' => 'A short reading',
            'instruction' => 'Read and answer.',
            'body_text' => 'Anna walks to school every morning.',
            'focus_words' => "walks, school\nmorning",
            'question_rows' => 'Where does Anna go? | School | Hospital | 1 | The passage says that Anna walks to school.',
        ]);

        $this->assertTrue($form->validate(['question_rows']));
        $content = $form->buildContent();
        $this->assertSame('Anna walks to school every morning.', $content['passage']);
        $this->assertSame(['walks', 'school', 'morning'], $content['focus_words']);
        $this->assertSame('School', $content['questions'][0]['answer']);
        $this->assertSame(6, $content['word_count']);
    }

    public function testRejectsQuestionAnswerOutsideOptions()
    {
        $form = new SkillActivityForm([
            'skill' => SkillActivity::SKILL_LISTENING,
            'question_rows' => 'Where? | Home | Work | Park | This answer is not an option.',
        ]);

        $this->assertFalse($form->validate(['question_rows']));
        $this->assertNotEmpty($form->getErrors('question_rows'));
    }

    public function testActivityTypesAreScopedToEachSkill()
    {
        $types = SkillActivityForm::activityTypes();
        $this->assertSame(['multiple_choice'], $types[SkillActivity::SKILL_READING]);
        $this->assertContains(SkillActivity::TYPE_WRITING_PARAGRAPH, $types[SkillActivity::SKILL_WRITING]);
        $this->assertContains(SkillActivity::TYPE_SPEAKING_ROLE_PLAY, $types[SkillActivity::SKILL_SPEAKING]);
    }

    public function testActivityTypeLabelsFollowTheCurrentLanguage()
    {
        $application = new \yii\console\Application([
            'id' => 'activity-type-label-test',
            'basePath' => dirname(__DIR__, 4),
            'language' => 'vi-VN',
            'components' => [
                'i18n' => [
                    'translations' => [
                        'app*' => [
                            'class' => \yii\i18n\PhpMessageSource::class,
                            'basePath' => '@common/messages',
                        ],
                    ],
                ],
            ],
        ]);
        try {
            $labels = SkillActivityForm::flatActivityTypes();

            $this->assertSame('Trắc nghiệm', $labels['multiple_choice']);
            $this->assertSame('Nghe và chọn', $labels['listen_and_choose']);
            $this->assertSame('Dịch câu', $labels[SkillActivity::TYPE_WRITING_SENTENCE]);
            $this->assertSame('Viết đoạn văn', $labels[SkillActivity::TYPE_WRITING_PARAGRAPH]);
            $this->assertSame('Đọc thành tiếng', $labels[SkillActivity::TYPE_SPEAKING_READ_ALOUD]);
            $this->assertSame('Trả lời ngắn', $labels[SkillActivity::TYPE_SPEAKING_SHORT_ANSWER]);
            $this->assertSame('Đóng vai', $labels[SkillActivity::TYPE_SPEAKING_ROLE_PLAY]);
        } finally {
            \Yii::$app = null;
        }
    }

    public function testManualActivityCanBelongToSharedLibrary()
    {
        $form = new SkillActivityForm([
            'title' => 'Shared reading',
            'instruction' => 'Read and answer.',
            'body_text' => 'Anna walks to school every morning.',
            'question_rows' => 'Where does Anna go? | School | Hospital | 1 | The passage says that Anna walks to school.',
        ]);

        $this->assertTrue($form->validate(), json_encode($form->getErrors()));
    }

    public function testAiActivityCanBelongToSharedLibrary()
    {
        $form = new SkillActivityGenerateForm();

        $this->assertTrue($form->validate(), json_encode($form->getErrors()));
    }

    public function testInactiveIsAValidActivityStatus()
    {
        $form = new SkillActivityForm([
            'status' => SkillActivity::STATUS_INACTIVE,
            'title' => 'Temporarily hidden reading',
            'instruction' => 'Read and answer.',
            'body_text' => 'Anna walks to school every morning.',
            'question_rows' => 'Where does Anna go? | School | Hospital | 1 | The passage says that Anna walks to school.',
        ]);

        $this->assertTrue($form->validate(), json_encode($form->getErrors()));
    }
}
