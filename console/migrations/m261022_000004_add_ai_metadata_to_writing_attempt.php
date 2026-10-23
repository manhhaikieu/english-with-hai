<?php

use yii\db\Migration;

class m261022_000004_add_ai_metadata_to_writing_attempt extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%writing_attempt}}',
            'evaluation_source',
            $this->string(32)->notNull()->defaultValue('local-fallback')->after('improvements')
        );
        $this->addColumn('{{%writing_attempt}}', 'subscores', $this->text()->null()->after('evaluation_source'));
        $this->addColumn('{{%writing_attempt}}', 'ai_provider', $this->string(32)->null()->after('subscores'));
        $this->addColumn('{{%writing_attempt}}', 'ai_model', $this->string(100)->null()->after('ai_provider'));
        $this->addColumn('{{%writing_attempt}}', 'prompt_version', $this->string(50)->null()->after('ai_model'));
        $this->addColumn('{{%writing_attempt}}', 'latency_ms', $this->integer()->null()->after('prompt_version'));
        $this->addColumn('{{%writing_attempt}}', 'request_id', $this->char(36)->null()->after('latency_ms'));
        $this->createIndex(
            'idx-writing-attempt-request-id',
            '{{%writing_attempt}}',
            'request_id',
            true
        );
    }

    public function safeDown()
    {
        $this->dropIndex('idx-writing-attempt-request-id', '{{%writing_attempt}}');
        $this->dropColumn('{{%writing_attempt}}', 'request_id');
        $this->dropColumn('{{%writing_attempt}}', 'latency_ms');
        $this->dropColumn('{{%writing_attempt}}', 'prompt_version');
        $this->dropColumn('{{%writing_attempt}}', 'ai_model');
        $this->dropColumn('{{%writing_attempt}}', 'ai_provider');
        $this->dropColumn('{{%writing_attempt}}', 'subscores');
        $this->dropColumn('{{%writing_attempt}}', 'evaluation_source');
    }
}
