<?php

namespace frontend\tests\unit\services;

use common\models\GrammarQuestion;
use frontend\services\GrammarAnswerEvaluator;
use PHPUnit\Framework\TestCase;

class GrammarAnswerEvaluatorTest extends TestCase
{
    /**
     * @dataProvider acceptedAnswerProvider
     */
    public function testAcceptsEquivalentAnswers(string $type, $answer, array $acceptedAnswers)
    {
        $question = $this->question($type, $acceptedAnswers);

        $this->assertTrue((new GrammarAnswerEvaluator())->evaluate($question, $answer));
    }

    public function acceptedAnswerProvider(): array
    {
        return [
            'multiple choice ignores case' => [GrammarQuestion::TYPE_MULTIPLE_CHOICE, "DOESN'T", ["doesn't"]],
            'fill blank ignores surrounding whitespace' => [GrammarQuestion::TYPE_FILL_BLANK, '  Do  ', ['do']],
            'word order accepts token array' => [GrammarQuestion::TYPE_WORD_ORDER, ['Do', 'you', 'work', 'here'], ['Do you work here']],
            'correction ignores terminal punctuation' => [GrammarQuestion::TYPE_ERROR_CORRECTION, 'Does he work here?', ['Does he work here']],
            'translation normalizes curly apostrophe' => [GrammarQuestion::TYPE_TRANSLATION, 'She doesn’t drink coffee.', ["She doesn't drink coffee"]],
        ];
    }

    public function testRejectsIncorrectAndNonScalarAnswers()
    {
        $question = $this->question(GrammarQuestion::TYPE_FILL_BLANK, ['does']);
        $evaluator = new GrammarAnswerEvaluator();

        $this->assertFalse($evaluator->evaluate($question, 'do'));
        $this->assertFalse($evaluator->evaluate($question, ['unexpected' => 'value']));
    }

    private function question(string $type, array $acceptedAnswers): GrammarQuestion
    {
        return new class([
            'type' => $type,
            'accepted_answers_json' => json_encode($acceptedAnswers, JSON_UNESCAPED_UNICODE),
        ]) extends GrammarQuestion {
            public function attributes()
            {
                return ['type', 'accepted_answers_json'];
            }
        };
    }
}
