<?php

use common\models\SkillActivity;
use common\services\ReadingActivityLibrary;
use yii\db\Migration;

class m261025_000002_seed_reading_topic_library extends Migration
{
    public function safeUp()
    {
        $timestamp = time();
        $rows = [];

        foreach (ReadingActivityLibrary::build() as $activity) {
            $contentJson = json_encode(
                $activity['content'],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            if ($contentJson === false) {
                throw new RuntimeException('Unable to encode the reading library activity.');
            }

            $contentHash = hash('sha256', implode('|', [
                ReadingActivityLibrary::SOURCE,
                $activity['topic'],
                $activity['level'],
                $contentJson,
            ]));
            $exists = (new \yii\db\Query())
                ->from('{{%skill_activity}}')
                ->where(['content_hash' => $contentHash])
                ->exists($this->db);
            if ($exists) {
                continue;
            }

            $rows[] = [
                null,
                SkillActivity::SKILL_READING,
                $activity['activity_type'],
                $activity['level'],
                $activity['topic'],
                $contentJson,
                ReadingActivityLibrary::SOURCE,
                SkillActivity::STATUS_ACTIVE,
                $contentHash,
                $timestamp,
                $timestamp,
            ];
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            $this->batchInsert('{{%skill_activity}}', [
                'course_id',
                'skill',
                'activity_type',
                'level',
                'topic',
                'content_json',
                'source',
                'status',
                'content_hash',
                'created_at',
                'updated_at',
            ], $chunk);
        }
    }

    public function safeDown()
    {
        $this->delete('{{%skill_activity}}', [
            'source' => ReadingActivityLibrary::SOURCE,
        ]);
    }
}
