<?php

use yii\db\Migration;
use yii\db\Query;

/**
 * Introduces independently managed, revocable enrollment codes per course.
 */
class m261028_000002_create_course_invite_code_table extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%course}}', 'access_mode', $this->string(16)->notNull()->defaultValue('free')->after('enrollment_code_hash'));

        $this->createTable('{{%course_invite_code}}', [
            'id'          => $this->primaryKey(),
            'course_id'   => $this->integer()->notNull(),
            'label'       => $this->string(120)->notNull(),
            'code_hash'   => $this->string()->notNull(),
            'code_hint'   => $this->string(32)->null(),
            'expires_at'  => $this->integer()->null(),
            'max_uses'    => $this->integer()->null(),
            'usage_count' => $this->integer()->notNull()->defaultValue(0),
            'is_active'   => $this->boolean()->notNull()->defaultValue(true),
            'created_by'  => $this->integer()->null(),
            'created_at'  => $this->integer()->notNull(),
            'updated_at'  => $this->integer()->notNull(),
        ]);

        $this->createIndex('idx-course-invite-code-course-active', '{{%course_invite_code}}', ['course_id', 'is_active']);
        $this->addForeignKey('fk-course-invite-code-course', '{{%course_invite_code}}', 'course_id', '{{%course}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-course-invite-code-creator', '{{%course_invite_code}}', 'created_by', '{{%user}}', 'id', 'SET NULL');

        $this->addColumn('{{%user_course}}', 'invite_code_id', $this->integer()->null()->after('course_id'));
        $this->createIndex('idx-user-course-invite-code', '{{%user_course}}', 'invite_code_id');
        $this->addForeignKey('fk-user-course-invite-code', '{{%user_course}}', 'invite_code_id', '{{%course_invite_code}}', 'id', 'SET NULL');

        $legacyCourses = (new Query())
            ->select(['id', 'enrollment_code_hash'])
            ->from('{{%course}}')
            ->where(['not', ['enrollment_code_hash' => null]])
            ->andWhere(['<>', 'enrollment_code_hash', ''])
            ->all($this->db);

        $now = time();
        foreach ($legacyCourses as $course) {
            $this->insert('{{%course_invite_code}}', [
                'course_id'   => $course['id'],
                'label'       => 'Mã cũ',
                'code_hash'   => $course['enrollment_code_hash'],
                'code_hint'   => null,
                'usage_count' => 0,
                'is_active'   => true,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $this->update('{{%course}}', ['access_mode' => 'code'], ['id' => $course['id']]);
        }

        // From this point the dedicated table is the source of truth.
        $this->update('{{%course}}', ['enrollment_code_hash' => null]);
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-user-course-invite-code', '{{%user_course}}');
        $this->dropIndex('idx-user-course-invite-code', '{{%user_course}}');
        $this->dropColumn('{{%user_course}}', 'invite_code_id');
        $this->dropForeignKey('fk-course-invite-code-creator', '{{%course_invite_code}}');
        $this->dropForeignKey('fk-course-invite-code-course', '{{%course_invite_code}}');
        $this->dropTable('{{%course_invite_code}}');
        $this->dropColumn('{{%course}}', 'access_mode');
    }
}
