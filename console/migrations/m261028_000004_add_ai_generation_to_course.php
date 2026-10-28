<?php

use yii\db\Migration;

class m261028_000004_add_ai_generation_to_course extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%course}}', 'generation_topic', $this->string(160)->after('description_en'));
        $this->addColumn('{{%course}}', 'target_level', $this->string(2)->after('generation_topic'));
        $this->addColumn('{{%course}}', 'target_word_count', $this->integer()->after('target_level'));
        $this->addColumn('{{%course}}', 'generation_source', $this->string(32)->after('target_word_count'));
    }

    public function safeDown()
    {
        $this->dropColumn('{{%course}}', 'generation_source');
        $this->dropColumn('{{%course}}', 'target_word_count');
        $this->dropColumn('{{%course}}', 'target_level');
        $this->dropColumn('{{%course}}', 'generation_topic');
    }
}
