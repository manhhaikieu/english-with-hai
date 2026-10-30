<?php

use yii\db\Migration;

class m261031_000004_add_memory_stability_to_srs_progress extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%user_word_progress}}',
            'memory_stability',
            $this->decimal(12, 6)->notNull()->defaultValue(1.000000)->after('level')
        );
        $this->addColumn(
            '{{%grammar_topic_progress}}',
            'memory_stability',
            $this->decimal(12, 6)->notNull()->defaultValue(1.000000)->after('mastery_level')
        );

        $decayFactor = -log(0.85);
        $relearningStability = 0.02 / $decayFactor;

        // Convert the old interval into an equivalent stability so existing
        // learner progress is preserved when the new scheduler takes over.
        $this->execute(
            'UPDATE {{%user_word_progress}} '
            . 'SET [[memory_stability]] = CASE '
            . 'WHEN [[interval_days]] > 0 THEN [[interval_days]] / :decay '
            . 'ELSE :relearning END',
            [':decay' => $decayFactor, ':relearning' => $relearningStability]
        );
        $this->execute(
            'UPDATE {{%grammar_topic_progress}} '
            . 'SET [[memory_stability]] = CASE '
            . 'WHEN [[interval_days]] > 0 THEN [[interval_days]] / :decay '
            . 'ELSE 1.0 END',
            [':decay' => $decayFactor]
        );
    }

    public function safeDown()
    {
        $this->dropColumn('{{%grammar_topic_progress}}', 'memory_stability');
        $this->dropColumn('{{%user_word_progress}}', 'memory_stability');
    }
}
