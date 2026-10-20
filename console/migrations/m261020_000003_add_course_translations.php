<?php

use yii\db\Migration;

/**
 * Adds English content for course titles and descriptions.
 */
class m261020_000003_add_course_translations extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%course}}', 'title_en', $this->string(255)->null()->after('title'));
        $this->addColumn('{{%course}}', 'description_en', $this->text()->null()->after('description'));

        $translations = [
            1 => [
                '1000 Basic Vocabulary Words',
                'A collection of the most common and essential vocabulary for building a strong everyday English foundation.',
            ],
            2 => [
                'IELTS 6.0 Academic',
                'Advanced academic vocabulary to help improve your band score in the IELTS speaking and writing tests.',
            ],
            3 => [
                'English for Information Technology',
                'Advanced programming, data structure, and software development terminology for developers.',
            ],
            4 => [
                'Conversational English',
                'Build natural reflexes and confidence in common everyday conversations.',
            ],
            5 => [
                'Business English',
                'Master professional workplace communication, negotiation, email writing, and persuasive presentations.',
            ],
            6 => [
                '2000 Basic Vocabulary Words',
                'Expand your intermediate everyday vocabulary to improve reading comprehension and fluent communication.',
            ],
            7 => [
                'Medical English for Doctors',
                'Anatomy, diseases, clinical symptoms, and professional medical communication in hospitals.',
            ],
            8 => [
                'English for Accounting',
                'Financial and accounting terminology for revenue reports, expenses, and corporate account balances.',
            ],
            9 => [
                '1000 Basic Chinese Vocabulary Words',
                'A structured collection of 1,000 essential Chinese words for beginners.',
            ],
        ];

        foreach ($translations as $id => [$title, $description]) {
            $this->update('{{%course}}', [
                'title_en'       => $title,
                'description_en' => $description,
            ], ['id' => $id]);
        }
    }

    public function safeDown()
    {
        $this->dropColumn('{{%course}}', 'description_en');
        $this->dropColumn('{{%course}}', 'title_en');
    }
}
