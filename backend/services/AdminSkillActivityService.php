<?php

namespace backend\services;

use backend\models\SkillActivityForm;
use backend\models\SkillActivityGenerateForm;
use common\models\AdminAuditLog;
use common\models\ContentTopic;
use common\models\SkillActivity;
use RuntimeException;
use Yii;

class AdminSkillActivityService
{
    /**
     * @param \backend\models\SkillActivityForm $form
     * @param \common\models\SkillActivity|null $activity
     * @return \common\models\SkillActivity|null
     * @throws \yii\db\Exception
     */
    public function save(SkillActivityForm $form, SkillActivity $activity = null)
    {
        if (!$form->validate()) {
            return null;
        }
        $courseId   = $activity === null ? null : $activity->course_id;
        $topic      = $this->findTopic($form->topic);
        $content    = $form->buildContent();
        $encoded    = $this->encodeContent($content);
        $attributes = [
            'course_id'     => $courseId,
            'skill'         => $form->skill,
            'activity_type' => $form->activity_type,
            'level'         => $form->level,
            'topic'         => $topic->name_en,
            'topic_id'      => $topic->id,
            'content_json'  => $encoded,
            'source'        => SkillActivity::SOURCE_MANUAL,
            'status'        => $activity === null ? SkillActivity::STATUS_DRAFT : $form->status,
            'content_hash'  => $this->hash((int)$courseId, $form->skill, $form->activity_type, $form->level,
                $encoded),
        ];

        $isRevision = $activity !== null
                      && $activity->getAttempts()->exists()
                      && $this->contentChanged($activity, $attributes);
        $target     = $isRevision ? new SkillActivity() : ($activity ?: new SkillActivity());
        if ($isRevision) {
            $attributes['status'] = SkillActivity::STATUS_DRAFT;
        }
        $target->setAttributes($attributes);
        if (!$target->save()) {
            $form->addErrors($target->getErrors());
            return null;
        }

        $action = $activity === null ? 'activity_create' : ($isRevision ? 'activity_revision_create' : 'activity_update');
        AdminAuditLog::recordSafely($action, 'skill_activity', $target->id, [
            'previous_id' => $isRevision ? (int)$activity->id : null,
            'skill'       => $target->skill,
            'level'       => $target->level,
            'status'      => $target->status,
        ]);
        return $target;
    }

    /**
     * @param \common\models\SkillActivity $activity
     * @return \common\models\SkillActivity
     * @throws \yii\db\Exception
     */
    public function duplicate(SkillActivity $activity)
    {
        $content                    = json_decode((string)$activity->content_json, true);
        $content                    = is_array($content) ? $content : [];
        $content['title']           = trim((string)($content['title'] ?? '')) . ' (Copy)';
        $content['duplicated_from'] = (int)$activity->id;
        $encoded                    = $this->encodeContent($content);
        $copy                       = new SkillActivity([
            'course_id'     => $activity->course_id,
            'skill'         => $activity->skill,
            'activity_type' => $activity->activity_type,
            'level'         => $activity->level,
            'topic'         => $activity->topic,
            'topic_id'      => $activity->topic_id,
            'content_json'  => $encoded,
            'source'        => SkillActivity::SOURCE_MANUAL,
            'status'        => SkillActivity::STATUS_DRAFT,
            'content_hash'  => $this->hash((int)$activity->course_id, $activity->skill, $activity->activity_type,
                $activity->level, $encoded),
        ]);
        if (!$copy->save()) {
            throw new RuntimeException('Unable to duplicate the activity.');
        }
        AdminAuditLog::recordSafely('activity_duplicate', 'skill_activity', $copy->id,
            ['source_id' => (int)$activity->id]);
        return $copy;
    }

    /**
     * @param \common\models\SkillActivity $activity
     * @param                              $status
     * @return void
     * @throws \yii\db\Exception
     */
    public function changeStatus(SkillActivity $activity, $status)
    {
        if (!in_array($status, [
            SkillActivity::STATUS_DRAFT,
            SkillActivity::STATUS_ACTIVE,
            SkillActivity::STATUS_INACTIVE,
            SkillActivity::STATUS_ARCHIVED,
        ], true)) {
            throw new RuntimeException('Unsupported activity status.');
        }
        $previous         = $activity->status;
        $activity->status = $status;
        if (!$activity->save(false, ['status', 'updated_at'])) {
            throw new RuntimeException('Unable to update the activity status.');
        }
        AdminAuditLog::recordSafely('activity_' . $status, 'skill_activity', $activity->id,
            ['previous_status' => $previous]);
    }

    /**
     * @param array $ids
     * @param       $status
     * @return int
     * @throws \yii\db\Exception
     */
    public function bulkChangeStatus(array $ids, $status)
    {
        $count = 0;
        foreach (SkillActivity::find()->where([
            'id' => array_values(array_unique(array_map('intval', $ids))),
        ])->each() as $activity) {
            $this->changeStatus($activity, $status);
            $count++;
        }
        return $count;
    }

    /**
     * @param \backend\models\SkillActivityGenerateForm $form
     * @return \common\models\SkillActivity|null
     * @throws \yii\base\InvalidConfigException
     * @throws \yii\db\Exception
     */
    public function generate(SkillActivityGenerateForm $form)
    {
        if (!$form->validate()) {
            return null;
        }
        $requestedTopic = $this->findTopic($form->topic);
        $result = Yii::$app->get('aiApi')->post('/api/v1/' . $form->skill . '/generate', [
            'skill'         => $form->skill,
            'activity_type' => $form->activity_type,
            'level'         => $form->level,
            'topic'         => $requestedTopic->name_en,
            'locale'        => Yii::$app->language === 'en-US' ? 'en-US' : 'vi-VN',
            'constraints'   => [
                'question_count' => in_array($form->level, ['A1', 'A2'], true) ? 3 : (in_array($form->level,
                    ['B1', 'B2'], true) ? 4 : 5),
                'topic_context' => [
                    'code' => $requestedTopic->code,
                    'description' => $requestedTopic->description,
                    'keywords' => $requestedTopic->keywords,
                    'guidance' => $requestedTopic->ai_prompt,
                ],
            ],
        ]);
        $data   = $result['data'] ?? [];
        if (($data['skill'] ?? null) !== $form->skill
            || ($data['level'] ?? null) !== $form->level
            || ($data['activity_type'] ?? null) !== $form->activity_type
            || !is_array($data['content'] ?? null)) {
            throw new RuntimeException('The AI service returned invalid practice content.');
        }
        $encoded  = $this->encodeContent($data['content']);
        $hash     = $this->hash(0, $form->skill, $form->activity_type, $form->level, $encoded);
        $existing = SkillActivity::findOne(['content_hash' => $hash]);
        if ($existing !== null) {
            AdminAuditLog::recordSafely('activity_generate_duplicate', 'skill_activity', $existing->id,
                ['content_hash' => $hash]);
            return $existing;
        }
        $normalizedTopic = SkillActivity::normalizePracticeTopic((string)($data['topic'] ?? $requestedTopic->name_en), $encoded);
        $topic = $this->findTopic($normalizedTopic);
        $activity = new SkillActivity([
            'course_id'     => null,
            'skill'         => $form->skill,
            'activity_type' => $form->activity_type,
            'level'         => $form->level,
            'topic'         => $topic->name_en,
            'topic_id'      => $topic->id,
            'content_json'  => $encoded,
            'source'        => SkillActivity::SOURCE_AI,
            'status'        => SkillActivity::STATUS_DRAFT,
            'content_hash'  => $hash,
        ]);
        if (!$activity->save()) {
            throw new RuntimeException('Unable to save the generated practice activity.');
        }
        AdminAuditLog::recordSafely('activity_generate', 'skill_activity', $activity->id, [
            'skill'  => $activity->skill,
            'level'  => $activity->level,
            'status' => $activity->status,
        ]);
        return $activity;
    }

    /**
     * @param \common\models\SkillActivity $activity
     * @param array                        $attributes
     * @return bool
     */
    private function contentChanged(SkillActivity $activity, array $attributes)
    {
        foreach (['course_id', 'skill', 'activity_type', 'level', 'topic_id', 'content_json'] as $name) {
            if ((string)$activity->$name !== (string)$attributes[$name]) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array $content
     * @return string
     */
    private function encodeContent(array $content)
    {
        $encoded = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            throw new RuntimeException('Unable to encode activity content.');
        }
        return $encoded;
    }

    /**
     * @param $courseId
     * @param $skill
     * @param $type
     * @param $level
     * @param $contentJson
     * @return string
     */
    private function hash($courseId, $skill, $type, $level, $contentJson)
    {
        return hash('sha256', implode('|', [$courseId, $skill, $type, $level, $contentJson]));
    }

    /**
     * @param $identifier
     * @return array|\yii\db\ActiveRecord|\yii\db\T
     */
    private function findTopic($identifier)
    {
        $topic = ContentTopic::findByIdentifier($identifier);
        if ($topic === null || $topic->status !== ContentTopic::STATUS_ACTIVE) {
            throw new RuntimeException('Unsupported or inactive content topic.');
        }
        return $topic;
    }
}
