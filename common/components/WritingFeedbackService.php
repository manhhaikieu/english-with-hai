<?php

namespace common\components;

use common\models\WritingAttempt;
use Yii;

/**
 * Gives immediate, explainable feedback for Vietnamese-to-English exercises.
 *
 * Combines reference-sentence comparison with LanguageTool grammar analysis.
 * A deterministic local checker keeps practice available if LanguageTool is down.
 */
class WritingFeedbackService
{
    /**
     * @param string $answer
     * @param string $reference
     * @return array
     */
    public function evaluate(string $answer, string $reference): array
    {
        $answer          = $this->cleanSentence($answer);
        $reference       = $this->cleanSentence($reference);
        $answerTokens    = $this->tokenize($answer);
        $referenceTokens = $this->tokenize($reference);

        $matched   = $this->matchedTokenCount($answerTokens, $referenceTokens);
        $recall    = $referenceTokens ? $matched / count($referenceTokens) : 0.0;
        $precision = $answerTokens ? $matched / count($answerTokens) : 0.0;
        $order     = $referenceTokens
            ? $this->longestCommonSubsequence($answerTokens, $referenceTokens) / count($referenceTokens)
            : 0.0;
        $grammar   = (new GrammarAnalysisService())->analyze($answer, $reference);

        similar_text(mb_strtolower($answer, 'UTF-8'), mb_strtolower($reference, 'UTF-8'), $characterSimilarity);
        $characterSimilarity /= 100;

        $score = (int)round(100 * (
                (0.30 * $recall)
                + (0.15 * $precision)
                + (0.20 * $order)
                + (0.25 * $grammar['score'])
                + (0.10 * $characterSimilarity)
            ));

        if ($answer === $reference) {
            $score = 100;
        }

        if (!$this->startsWithUppercase($answer)) {
            $score -= 3;
        }
        if (!$this->hasTerminalPunctuation($answer)) {
            $score -= 3;
        }

        $score     = max(0, min(100, $score));
        $strengths = $this->buildStrengths(
            $answer,
            $reference,
            $recall,
            $precision,
            $order,
            $grammar['score']
        );
        $improvements = $this->buildImprovements(
            $answer,
            $answerTokens,
            $referenceTokens,
            $recall,
            $precision,
            $order,
            $grammar
        );

        return [
            'score'        => $score,
            'status'       => $score >= WritingAttempt::PERFECT_SCORE
                ? WritingAttempt::STATUS_PERFECT
                : ($score >= WritingAttempt::COMPLETION_SCORE
                    ? WritingAttempt::STATUS_GOOD
                    : WritingAttempt::STATUS_RETRY),
            'strengths'    => $strengths,
            'improvements' => $improvements,
        ];
    }

    /**
     * @param string $answer
     * @param string $reference
     * @param float  $recall
     * @param float  $precision
     * @param float  $order
     * @param float  $grammarScore
     * @return array
     */
    private function buildStrengths(
        string $answer,
        string $reference,
        float  $recall,
        float  $precision,
        float  $order,
        float  $grammarScore
    ): array {
        $strengths = [];

        if ($answer === $reference) {
            return [
                Yii::t('app', 'Your sentence fully matches the reference sentence.'),
                Yii::t('app', 'Capitalization, vocabulary, word order, and punctuation are all accurate.'),
            ];
        }

        if ($recall >= 0.8) {
            $strengths[] = Yii::t('app', 'You used most of the important vocabulary from the sentence.');
        } elseif ($recall >= 0.5) {
            $strengths[] = Yii::t('app', 'You conveyed the main idea and included several correct keywords.');
        } else {
            $strengths[] = Yii::t('app',
                'You completed the sentence and made a clear attempt to express the idea in English.');
        }

        if ($order >= 0.75) {
            $strengths[] = Yii::t('app', 'The word order follows the suggested English structure well.');
        }

        if ($grammarScore >= 0.85) {
            $strengths[] = Yii::t('app', 'Your sentence uses the key grammar structure accurately.');
        }

        if ($precision >= 0.85) {
            $strengths[] = Yii::t('app', 'Your word choice is focused, with very few unnecessary words.');
        }

        if ($this->startsWithUppercase($answer) && $this->hasTerminalPunctuation($answer)) {
            $strengths[] = Yii::t('app', 'You used correct sentence capitalization and ending punctuation.');
        }

        return array_slice(array_values(array_unique($strengths)), 0, 3);
    }

    /**
     * @param string $answer
     * @param array  $answerTokens
     * @param array  $referenceTokens
     * @param float  $recall
     * @param float  $precision
     * @param float  $order
     * @param array  $grammar
     * @return array
     */
    private function buildImprovements(
        string $answer,
        array  $answerTokens,
        array  $referenceTokens,
        float  $recall,
        float  $precision,
        float  $order,
        array  $grammar
    ): array {
        $improvements = $grammar['issues'];
        $missing      = $this->tokenDifference($referenceTokens, $answerTokens);
        $missing      = $this->tokenDifference($missing, $grammar['missingWords']);
        $extra        = $this->tokenDifference($answerTokens, $referenceTokens);

        if ($missing) {
            $improvements[] = Yii::t('app', 'Review or add these words: {words}.', [
                'words' => implode(', ', array_slice(array_values(array_unique($missing)), 0, 6)),
            ]);
        }

        if ($extra && $precision < 0.8) {
            $improvements[] = Yii::t('app', 'Check whether these words are needed: {words}.', [
                'words' => implode(', ', array_slice(array_values(array_unique($extra)), 0, 6)),
            ]);
        }

        if ($order < 0.65 && $recall >= 0.45) {
            $improvements[] = Yii::t('app',
                'Rearrange the words to follow natural English sentence order.');
        }

        if (!$this->startsWithUppercase($answer)) {
            $improvements[] = Yii::t('app', 'Start the sentence with a capital letter.');
        }

        if (!$this->hasTerminalPunctuation($answer)) {
            $improvements[] = Yii::t('app', 'Add suitable punctuation at the end of the sentence.');
        }

        return array_slice(array_values(array_unique($improvements)), 0, 4);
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

    /**
     * @param array $answerTokens
     * @param array $referenceTokens
     * @return int
     */
    private function matchedTokenCount(array $answerTokens, array $referenceTokens): int
    {
        $answerCounts    = array_count_values($answerTokens);
        $referenceCounts = array_count_values($referenceTokens);
        $matched         = 0;

        foreach ($referenceCounts as $token => $count) {
            $matched += min($count, $answerCounts[$token] ?? 0);
        }

        return $matched;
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
     * @param array $left
     * @param array $right
     * @return int
     */
    private function longestCommonSubsequence(array $left, array $right): int
    {
        $previous = array_fill(0, count($right) + 1, 0);

        foreach ($left as $leftToken) {
            $current = [0];
            foreach ($right as $index => $rightToken) {
                $current[] = $leftToken === $rightToken
                    ? $previous[$index] + 1
                    : max($previous[$index + 1], $current[$index]);
            }
            $previous = $current;
        }

        return $previous[count($right)];
    }

    /**
     * @param string $sentence
     * @return string
     */
    private function cleanSentence(string $sentence): string
    {
        return trim((string)preg_replace('/\\s+/u', ' ', str_replace(['’', '‘'], "'", $sentence)));
    }

    /**
     * @param string $sentence
     * @return bool
     */
    private function startsWithUppercase(string $sentence): bool
    {
        return preg_match('/^\\p{Lu}/u', ltrim($sentence)) === 1;
    }

    /**
     * @param string $sentence
     * @return bool
     */
    private function hasTerminalPunctuation(string $sentence): bool
    {
        return preg_match('/[.!?]$/u', rtrim($sentence)) === 1;
    }
}
