<?php

namespace frontend\services;

use common\models\GrammarQuestion;

class GrammarAnswerEvaluator
{
    /**
     * @param \common\models\GrammarQuestion $question
     * @param                                $answer
     * @return bool
     */
    public function evaluate(GrammarQuestion $question, $answer): bool
    {
        $candidate = $question->type === GrammarQuestion::TYPE_WORD_ORDER && is_array($answer)
            ? implode(' ', $answer)
            : (is_scalar($answer) ? (string)$answer : '');
        $candidate = $this->normalize($candidate);
        if ($candidate === '') {
            return false;
        }
        foreach ($question->getAcceptedAnswers() as $accepted) {
            if ($candidate === $this->normalize((string)$accepted)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param string $value
     * @return string
     */
    public function normalize(string $value): string
    {
        $value = str_replace(['’', '‘', '“', '”'], ["'", "'", '"', '"'], trim($value));
        $value = preg_replace('/\s+/u', ' ', $value);
        $value = preg_replace('/[.!?]+$/u', '', $value);
        return mb_strtolower(trim((string)$value), 'UTF-8');
    }
}
