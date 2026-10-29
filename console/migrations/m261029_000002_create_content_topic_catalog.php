<?php

use common\models\SkillActivity;
use yii\db\Migration;
use yii\db\Query;

class m261029_000002_create_content_topic_catalog extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%content_topic}}', [
            'id' => $this->primaryKey(),
            'code' => $this->string(64)->notNull()->unique(),
            'name_vi' => $this->string(120)->notNull(),
            'name_en' => $this->string(120)->notNull(),
            'description' => $this->text(),
            'keywords' => $this->text(),
            'ai_prompt' => $this->text(),
            'sort_order' => $this->integer()->notNull()->defaultValue(0),
            'status' => $this->string(16)->notNull()->defaultValue('active'),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx-content-topic-status-order', '{{%content_topic}}', ['status', 'sort_order']);

        $timestamp = time();
        $topics = [
            ['daily-life', 'Đời sống hằng ngày', SkillActivity::TOPIC_DAILY_LIFE, 'Sinh hoạt, giao tiếp và các tình huống quen thuộc.', 'daily life, routine, family, home, community, sinh hoạt, gia đình', 'Prefer practical, high-frequency situations from everyday life.'],
            ['health-medicine', 'Sức khỏe & Y tế', SkillActivity::TOPIC_HEALTH_MEDICINE, 'Sức khỏe, chăm sóc y tế và lối sống lành mạnh.', 'health, medicine, doctor, hospital, nutrition, sức khỏe, y tế', 'Use accurate, accessible health contexts without giving medical advice.'],
            ['science-technology', 'Khoa học & Công nghệ', SkillActivity::TOPIC_SCIENCE_TECH, 'Khoa học, công nghệ số và đổi mới.', 'science, technology, software, computer, AI, khoa học, công nghệ', 'Use current but durable scientific and technology contexts.'],
            ['education-career', 'Giáo dục & Nghề nghiệp', SkillActivity::TOPIC_EDUCATION_CAREER, 'Học tập, công việc và phát triển nghề nghiệp.', 'education, career, school, university, workplace, giáo dục, nghề nghiệp', 'Focus on learning, workplace communication and career development.'],
            ['sports-lifestyle', 'Thể thao & Phong cách sống', SkillActivity::TOPIC_SPORTS_LIFESTYLE, 'Thể thao, sở thích, du lịch và phong cách sống.', 'sport, fitness, hobby, travel, lifestyle, thể thao, du lịch', 'Use motivating lifestyle contexts with varied real-world situations.'],
            ['culture-society', 'Văn hóa & Xã hội', SkillActivity::TOPIC_CULTURE_SOCIETY, 'Văn hóa, cộng đồng và các vấn đề xã hội.', 'culture, society, community, population, city, văn hóa, xã hội', 'Encourage balanced perspectives and culturally respectful examples.'],
        ];
        $rows = [];
        foreach ($topics as $index => $topic) {
            $rows[] = [$topic[0], $topic[1], $topic[2], $topic[3], $topic[4], $topic[5], ($index + 1) * 10, 'active', $timestamp, $timestamp];
        }
        $this->batchInsert('{{%content_topic}}', ['code', 'name_vi', 'name_en', 'description', 'keywords', 'ai_prompt', 'sort_order', 'status', 'created_at', 'updated_at'], $rows);

        $this->addColumn('{{%skill_activity}}', 'topic_id', $this->integer()->after('topic'));
        $topicIds = (new Query())->select(['id', 'name_en'])->from('{{%content_topic}}')->indexBy('name_en')->column($this->db);
        $dailyLifeId = (int)$topicIds[SkillActivity::TOPIC_DAILY_LIFE];
        $groupedActivityIds = [];
        foreach ((new Query())->select(['id', 'topic', 'content_json'])->from('{{%skill_activity}}')->each(500, $this->db) as $activity) {
            $legacyTopic = trim((string)$activity['topic']);
            $normalized = isset($topicIds[$legacyTopic])
                ? $legacyTopic
                : SkillActivity::normalizePracticeTopic($legacyTopic, (string)$activity['content_json']);
            $topicId = (int)($topicIds[$normalized] ?? $dailyLifeId);
            $groupedActivityIds[$topicId][] = (int)$activity['id'];
        }
        foreach ($groupedActivityIds as $topicId => $activityIds) {
            $this->update('{{%skill_activity}}', ['topic_id' => $topicId], ['id' => $activityIds]);
        }
        $this->alterColumn('{{%skill_activity}}', 'topic_id', $this->integer()->notNull());
        $this->createIndex('idx-skill-activity-topic', '{{%skill_activity}}', 'topic_id');
        $this->addForeignKey('fk-skill-activity-topic', '{{%skill_activity}}', 'topic_id', '{{%content_topic}}', 'id', 'RESTRICT', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-skill-activity-topic', '{{%skill_activity}}');
        $this->dropIndex('idx-skill-activity-topic', '{{%skill_activity}}');
        $this->dropColumn('{{%skill_activity}}', 'topic_id');
        $this->dropTable('{{%content_topic}}');
    }
}
