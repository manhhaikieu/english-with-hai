<?php

namespace frontend\services;

use common\components\AiApiClient;
use common\exceptions\AiApiException;
use common\models\Course;
use common\models\SkillActivity;
use RuntimeException;
use Yii;

/**
 * Generates, validates, and caches one missing skill activity through the AI backend.
 */
class SkillActivityGenerationService
{
    /**
     * @param Course $course
     * @param string $skill
     * @param string $level
     * @return SkillActivity
     * @throws AiApiException
     */
    public function generate(Course $course, $skill, $level)
    {
        $activityType = $this->getActivityType($skill);
        $topic        = mb_substr((string)$course->getLocalizedTitle(), 0, 100, 'UTF-8');

        /** @var AiApiClient $client */
        $client = Yii::$app->get('aiApi');
        $result = $client->post('/api/v1/' . $skill . '/generate', [
            'skill'         => $skill,
            'activity_type' => $activityType,
            'level'         => $level,
            'topic'         => $topic,
            'locale'        => Yii::$app->language === 'en-US' ? 'en-US' : 'vi-VN',
            'constraints'   => [
                'question_count' => 1,
                'course_title'   => (string)$course->getLocalizedTitle(),
            ],
        ]);

        $data = $result['data'] ?? null;
        if (!is_array($data)
            || ($data['skill'] ?? null) !== $skill
            || ($data['level'] ?? null) !== $level
            || ($data['activity_type'] ?? null) !== $activityType
            || !is_array($data['content'] ?? null)
        ) {
            throw new RuntimeException(Yii::t('app', 'The AI service returned invalid practice content.'));
        }

        $contentJson = json_encode(
            $data['content'],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        if ($contentJson === false) {
            throw new RuntimeException(Yii::t('app', 'The AI service returned invalid practice content.'));
        }

        $contentHash = hash('sha256', implode('|', [
            (int)$course->id,
            $skill,
            $activityType,
            $level,
            $contentJson,
        ]));
        $existing = SkillActivity::findOne(['content_hash' => $contentHash]);
        if ($existing !== null) {
            return $existing;
        }

        $activity = new SkillActivity([
            'course_id'     => (int)$course->id,
            'skill'         => $skill,
            'activity_type' => $activityType,
            'level'         => $level,
            'topic'         => mb_substr((string)($data['topic'] ?? $topic), 0, 100, 'UTF-8'),
            'content_json'  => $contentJson,
            'source'        => SkillActivity::SOURCE_AI,
            'status'        => SkillActivity::STATUS_ACTIVE,
            'content_hash'  => $contentHash,
        ]);
        if (!$activity->save()) {
            Yii::error(['skillActivityErrors' => $activity->getErrors()], __METHOD__);
            throw new RuntimeException(Yii::t('app', 'Unable to save the generated practice activity.'));
        }

        return $activity;
    }

    /**
     * @param string $skill
     * @return string
     */
    private function getActivityType($skill)
    {
        $types = [
            SkillActivity::SKILL_READING   => 'multiple_choice',
            SkillActivity::SKILL_LISTENING => 'listen_and_choose',
            SkillActivity::SKILL_WRITING   => 'sentence_translation',
            SkillActivity::SKILL_SPEAKING  => 'short_answer',
        ];

        if (!isset($types[$skill])) {
            throw new RuntimeException(Yii::t('app', 'Unsupported practice skill.'));
        }

        return $types[$skill];
    }
}
