<?php

use common\models\SkillActivity;
use common\services\ListeningActivityLibrary;
use common\services\ReadingActivityLibrary;
use common\services\SpeakingActivityLibrary;
use common\services\WritingActivityLibrary;
use yii\db\Migration;
use yii\db\Query;

class m261029_000001_seed_c2_skill_activity_library extends Migration
{
    private const LEVEL = 'C2';

    public function safeUp()
    {
        $this->insertLibrary(ReadingActivityLibrary::class, SkillActivity::SKILL_READING, false);
        $this->insertLibrary(ListeningActivityLibrary::class, SkillActivity::SKILL_LISTENING, false);
        $this->insertLibrary(WritingActivityLibrary::class, SkillActivity::SKILL_WRITING, true);
        $this->insertLibrary(SpeakingActivityLibrary::class, SkillActivity::SKILL_SPEAKING, true);
    }

    public function safeDown()
    {
        $this->delete('{{%skill_activity}}', [
            'and',
            ['level' => self::LEVEL],
            ['source' => [
                ReadingActivityLibrary::SOURCE,
                ListeningActivityLibrary::SOURCE,
                WritingActivityLibrary::SOURCE,
                SpeakingActivityLibrary::SOURCE,
            ]],
        ]);
    }

    /**
     * @param class-string $libraryClass
     * @param string $skill
     * @param bool $hashActivityType
     */
    private function insertLibrary($libraryClass, $skill, $hashActivityType)
    {
        $timestamp = time();
        $rows = [];

        foreach ($libraryClass::build() as $activity) {
            if ($activity['level'] !== self::LEVEL) {
                continue;
            }

            $contentJson = json_encode(
                $activity['content'],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            if ($contentJson === false) {
                throw new RuntimeException('Unable to encode the C2 skill activity.');
            }

            $hashParts = [$libraryClass::SOURCE];
            if ($hashActivityType) {
                $hashParts[] = $activity['activity_type'];
            }
            $hashParts[] = $activity['topic'];
            $hashParts[] = $activity['level'];
            $hashParts[] = $contentJson;
            $contentHash = hash('sha256', implode('|', $hashParts));

            $exists = (new Query())
                ->from('{{%skill_activity}}')
                ->where(['content_hash' => $contentHash])
                ->exists($this->db);
            if ($exists) {
                continue;
            }

            $rows[] = [
                null,
                $skill,
                $activity['activity_type'],
                $activity['level'],
                $activity['topic'],
                $contentJson,
                $libraryClass::SOURCE,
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
}
