<?php

use yii\db\Migration;
use yii\db\Query;

/**
 * Adds explicit administrator access and server-side course enrollment codes.
 */
class m261020_000001_harden_access_and_enrollment extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%user}}', 'is_admin', $this->boolean()->notNull()->defaultValue(false)->after('status'));
        $this->addColumn('{{%course}}', 'enrollment_code_hash', $this->string()->null()->after('image'));

        // Older application code could create duplicate enrollments during races.
        $rows = (new Query())
            ->select(['id', 'user_id', 'course_id'])
            ->from('{{%user_course}}')
            ->orderBy(['user_id' => SORT_ASC, 'course_id' => SORT_ASC, 'id' => SORT_ASC])
            ->all($this->db);

        $seen = [];
        foreach ($rows as $row) {
            $key = $row['user_id'] . ':' . $row['course_id'];
            if (isset($seen[$key])) {
                $this->delete('{{%user_course}}', ['id' => $row['id']]);
                continue;
            }
            $seen[$key] = true;
        }

        $this->createIndex(
            'idx-unique-user-course',
            '{{%user_course}}',
            ['user_id', 'course_id'],
            true
        );

        $this->createIndex(
            'idx-user-course-next-review',
            '{{%user_word_progress}}',
            ['user_id', 'course_id', 'next_review_at']
        );
    }

    public function safeDown()
    {
        $this->dropIndex('idx-user-course-next-review', '{{%user_word_progress}}');
        $this->dropIndex('idx-unique-user-course', '{{%user_course}}');
        $this->dropColumn('{{%course}}', 'enrollment_code_hash');
        $this->dropColumn('{{%user}}', 'is_admin');
    }
}
