<?php

namespace common\components;

use Yii;

/**
 * Performs deterministic, reference-aware structure checks.
 */
class EnglishGrammarService implements GrammarCheckerInterface
{
    private const FUNCTION_WORDS = [
        'a', 'an', 'the',
        'am', 'is', 'are', 'was', 'were', 'be', 'been', 'being',
        'have', 'has', 'had', 'do', 'does', 'did',
        'can', 'could', 'will', 'would', 'shall', 'should', 'may', 'might', 'must',
        'i', 'you', 'he', 'she', 'it', 'we', 'they',
        'me', 'him', 'her', 'us', 'them', 'my', 'your', 'his', 'its', 'our', 'their',
        'this', 'that', 'these', 'those',
        'to', 'of', 'in', 'on', 'at', 'for', 'from', 'with', 'by', 'about', 'as',
        'into', 'through', 'during', 'before', 'after', 'above', 'below', 'over', 'under',
        'and', 'but', 'or', 'so', 'because', 'if', 'although', 'while', 'than', 'that',
        'not', 'no', 'there', 'here',
    ];

    /**
     * @param string $answer
     * @param string $reference
     * @return array
     */
    public function analyze(string $answer, string $reference): array
    {
        $answerTokens          = $this->tokenize($answer);
        $referenceTokens       = $this->tokenize($reference);
        $referenceGrammarWords = array_values(array_filter($referenceTokens, function ($token) {
            return in_array($token, self::FUNCTION_WORDS, true);
        }));
        $answerGrammarWords = array_values(array_filter($answerTokens, function ($token) {
            return in_array($token, self::FUNCTION_WORDS, true);
        }));
        $missingGrammarWords = $this->tokenDifference($referenceGrammarWords, $answerGrammarWords);
        $functionWordScore   = $referenceGrammarWords
            ? 1 - (count($missingGrammarWords) / count($referenceGrammarWords))
            : 1.0;
        $sequenceScore = $this->sequenceScore($answerTokens, $referenceTokens);
        $issues        = [];

        if ($missingGrammarWords) {
            $issues[] = Yii::t('app', 'Review these grammar words: {words}.', [
                'words' => implode(', ', array_values(array_unique($missingGrammarWords))),
            ]);
        }

        if ($this->hasArticleError($answerTokens)) {
            $issues[] = Yii::t('app', 'Check the use of "a" and "an" before nouns.');
        }

        $repeatedWords = $this->findRepeatedWords($answerTokens);
        if ($repeatedWords) {
            $issues[] = Yii::t('app', 'Remove repeated words: {words}.', [
                'words' => implode(', ', $repeatedWords),
            ]);
        }

        if ($sequenceScore < 0.65 && $this->tokenOverlap($answerTokens, $referenceTokens) >= 0.6) {
            $issues[] = Yii::t(
                'app',
                'The vocabulary is relevant, but the grammatical word order needs adjustment.'
            );
        }

        return [
            'score'        => max(0.0, min(1.0, (0.6 * $functionWordScore) + (0.4 * $sequenceScore))),
            'issues'       => array_values(array_unique($issues)),
            'missingWords' => $missingGrammarWords,
        ];
    }

    /**
     * @param array $answerTokens
     * @param array $referenceTokens
     * @return float
     */
    private function sequenceScore(array $answerTokens, array $referenceTokens): float
    {
        $referencePairs = $this->tokenPairs($referenceTokens);
        if (!$referencePairs) {
            return 1.0;
        }

        $answerCounts = array_count_values($this->tokenPairs($answerTokens));
        $matched      = 0;
        foreach ($referencePairs as $pair) {
            if (($answerCounts[$pair] ?? 0) > 0) {
                $matched++;
                $answerCounts[$pair]--;
            }
        }

        return $matched / count($referencePairs);
    }

    /**
     * @param array $tokens
     * @return array
     */
    private function tokenPairs(array $tokens): array
    {
        $pairs = [];
        for ($index = 0, $lastIndex = count($tokens) - 1; $index < $lastIndex; $index++) {
            $pairs[] = $tokens[$index] . "\x1F" . $tokens[$index + 1];
        }

        return $pairs;
    }

    /**
     * @param array $answerTokens
     * @param array $referenceTokens
     * @return float
     */
    private function tokenOverlap(array $answerTokens, array $referenceTokens): float
    {
        if (!$referenceTokens) {
            return 0.0;
        }

        $answerCounts = array_count_values($answerTokens);
        $matched      = 0;
        foreach ($referenceTokens as $token) {
            if (($answerCounts[$token] ?? 0) > 0) {
                $matched++;
                $answerCounts[$token]--;
            }
        }

        return $matched / count($referenceTokens);
    }

    /**
     * @param array $tokens
     * @return bool
     */
    private function hasArticleError(array $tokens): bool
    {
        for ($index = 0, $lastIndex = count($tokens) - 1; $index < $lastIndex; $index++) {
            $article  = $tokens[$index];
            $nextWord = $tokens[$index + 1];
            if ($article === 'a' && preg_match('/^[aeio]/', $nextWord)) {
                return true;
            }
            if ($article === 'an' && preg_match('/^[bcdfgjklmnpqrstvwxyz]/', $nextWord)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array $tokens
     * @return array
     */
    private function findRepeatedWords(array $tokens): array
    {
        $repeated = [];
        for ($index = 1, $count = count($tokens); $index < $count; $index++) {
            if ($tokens[$index] === $tokens[$index - 1]) {
                $repeated[] = $tokens[$index];
            }
        }

        return array_values(array_unique($repeated));
    }

    /**
     * @param array $source
     * @param array $subtract
     * @return array
     */
    private function tokenDifference(array $source, array $subtract): array
    {
        $remaining  = array_count_values($subtract);
        $difference = [];
        foreach ($source as $token) {
            if (($remaining[$token] ?? 0) > 0) {
                $remaining[$token]--;
            } else {
                $difference[] = $token;
            }
        }

        return $difference;
    }

    /**
     * @param string $sentence
     * @return array
     */
    private function tokenize(string $sentence): array
    {
        preg_match_all("/[a-z]+(?:'[a-z]+)?|\\d+(?:\\.\\d+)?/iu", mb_strtolower($sentence, 'UTF-8'), $matches);
        return $matches[0];
    }
}
