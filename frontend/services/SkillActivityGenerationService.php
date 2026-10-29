<?php

namespace frontend\services;

use common\components\AiApiClient;
use common\exceptions\AiApiException;
use common\models\Course;
use common\models\ContentTopic;
use common\models\SkillActivity;
use RuntimeException;
use Yii;

/**
 * Generates, validates, and caches one missing skill activity through the AI backend.
 */
class SkillActivityGenerationService
{
    /**
     * @param Course      $course
     * @param string      $skill
     * @param string      $level
     * @param string|null $topic
     * @param array       $constraints
     * @return SkillActivity
     * @throws AiApiException
     */
    public function generate(
        Course $course,
               $skill,
               $level,
               $topic = null,
        array  $constraints = [],
               $requestedActivityType = null
    ) {
        $activityType   = $requestedActivityType === null
            ? $this->getActivityType($skill)
            : (string)$requestedActivityType;
        $isWritingType  = $skill === SkillActivity::SKILL_WRITING
                          && in_array($activityType, SkillActivity::getWritingActivityTypes(), true);
        $isSpeakingType = $skill === SkillActivity::SKILL_SPEAKING
                          && in_array($activityType, SkillActivity::getSpeakingActivityTypes(), true);
        if (!$isWritingType && !$isSpeakingType) {
            $activityType = $this->getActivityType($skill);
        }
        $topic = trim((string)$topic);
        if ($topic === '') {
            $topic = SkillActivity::TOPIC_DAILY_LIFE;
        }
        $topic        = mb_substr($topic, 0, SkillActivity::TOPIC_MAX_LENGTH, 'UTF-8');
        $contentTopic = ContentTopic::findByIdentifier($topic);
        if ($contentTopic === null || $contentTopic->status !== ContentTopic::STATUS_ACTIVE) {
            throw new RuntimeException(Yii::t('app', 'The selected topic is not available.'));
        }

        $defaultConstraints = [
            'question_count' => $this->getQuestionCount($skill, $level),
            'course_title'   => (string)$course->getLocalizedTitle(),
            'topic_context'  => [
                'code'        => $contentTopic->code,
                'description' => $contentTopic->description,
                'keywords'    => $contentTopic->keywords,
                'guidance'    => $contentTopic->ai_prompt,
            ],
        ];

        /** @var AiApiClient $client */
        $client = Yii::$app->get('aiApi');
        $result = $client->post('/api/v1/' . $skill . '/generate', [
            'skill'         => $skill,
            'activity_type' => $activityType,
            'level'         => $level,
            'topic'         => $contentTopic->name_en,
            'locale'        => Yii::$app->language === 'en-US' ? 'en-US' : 'vi-VN',
            'constraints'   => array_merge($defaultConstraints, $constraints),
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
        $existing    = SkillActivity::findOne(['content_hash' => $contentHash]);
        if ($existing !== null) {
            return $existing;
        }

        $activity = new SkillActivity([
            'course_id'     => (int)$course->id,
            'skill'         => $skill,
            'activity_type' => $activityType,
            'level'         => $level,
            'topic'         => $contentTopic->name_en,
            'topic_id'      => $contentTopic->id,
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
            SkillActivity::SKILL_WRITING   => SkillActivity::TYPE_WRITING_SENTENCE,
            SkillActivity::SKILL_SPEAKING  => SkillActivity::TYPE_SPEAKING_SHORT_ANSWER,
        ];

        if (!isset($types[$skill])) {
            throw new RuntimeException(Yii::t('app', 'Unsupported practice skill.'));
        }

        return $types[$skill];
    }

    /**
     * @param string $skill
     * @param string $level
     * @return int
     */
    private function getQuestionCount($skill, $level)
    {
        if (!in_array($skill, [SkillActivity::SKILL_READING, SkillActivity::SKILL_LISTENING], true)) {
            return 1;
        }

        $counts = [
            'A1' => 3,
            'A2' => 3,
            'B1' => 4,
            'B2' => 4,
            'C1' => 5,
            'C2' => 5,
        ];

        return $counts[$level] ?? 3;
    }
}
