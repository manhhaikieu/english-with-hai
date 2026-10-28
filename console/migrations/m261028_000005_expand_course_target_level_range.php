<?php

use yii\db\Migration;

class m261028_000005_expand_course_target_level_range extends Migration
{
    public function safeUp()
    {
        $this->alterColumn('{{%course}}', 'target_level', $this->string(5));
    }

    public function safeDown()
    {
        $this->update('{{%course}}', ['target_level' => null], ['like', 'target_level', '-']);
        $this->alterColumn('{{%course}}', 'target_level', $this->string(2));
    }
}
