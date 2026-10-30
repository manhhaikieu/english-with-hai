<?php

use yii\db\Migration;

class m261030_000003_remove_grammar_level_add_scope extends Migration
{
    public function safeUp()
    {
        $topicTable = $this->db->schema->getTableSchema('{{%grammar_topic}}', true);
        if (isset($topicTable->columns['level'])) {
            $this->dropIndex('idx-grammar-topic-catalog', '{{%grammar_topic}}');
            $this->dropColumn('{{%grammar_topic}}', 'level');
        }
        $topicTable = $this->db->schema->getTableSchema('{{%grammar_topic}}', true);
        if (!isset($topicTable->columns['is_extended'])) {
            $this->addColumn('{{%grammar_topic}}', 'is_extended', $this->boolean()->notNull()->defaultValue(false)->after('sort_order'));
        }
        $indexes = $this->db->schema->getTableIndexes('{{%grammar_topic}}', true);
        if (!isset($indexes['idx-grammar-topic-catalog'])) {
            $this->createIndex('idx-grammar-topic-catalog', '{{%grammar_topic}}', ['status', 'category_vi', 'sort_order', 'is_extended']);
        }

        $userTable = $this->db->schema->getTableSchema('{{%user}}', true);
        if (!isset($userTable->columns['grammar_tense_scope'])) {
            $this->addColumn('{{%user}}', 'grammar_tense_scope', $this->string(8)->notNull()->defaultValue('full')->after('phone'));
        }
    }

    public function safeDown()
    {
        $userTable = $this->db->schema->getTableSchema('{{%user}}', true);
        if (isset($userTable->columns['grammar_tense_scope'])) {
            $this->dropColumn('{{%user}}', 'grammar_tense_scope');
        }
        $topicTable = $this->db->schema->getTableSchema('{{%grammar_topic}}', true);
        if (isset($topicTable->columns['is_extended'])) {
            $this->dropIndex('idx-grammar-topic-catalog', '{{%grammar_topic}}');
            $this->dropColumn('{{%grammar_topic}}', 'is_extended');
        }
        $topicTable = $this->db->schema->getTableSchema('{{%grammar_topic}}', true);
        if (!isset($topicTable->columns['level'])) {
            $this->addColumn('{{%grammar_topic}}', 'level', $this->string(2)->notNull()->defaultValue('A1')->after('slug'));
        }
        $this->createIndex('idx-grammar-topic-catalog', '{{%grammar_topic}}', ['status', 'level', 'sort_order']);
    }
}
