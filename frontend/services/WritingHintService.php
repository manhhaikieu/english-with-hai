<?php

namespace frontend\services;

use common\components\AiApiClient;
use common\models\SkillActivity;
use common\models\WritingAttempt;
use Throwable;
use Yii;

class WritingHintService
{
    private const API_ENDPOINT            = '/api/v1/writing/hint';
    private const MAX_FOCUS_WORDS         = 6;
    private const DEFAULT_MAX_WORDS       = 30;
    private const SCAFFOLD_VISIBLE_EVERY  = 4;
    private const SCAFFOLD_MAX_WORDS      = 20;

    public function build(SkillActivity $activity, array $content, $hintLevel, $draft = '')
    {
        $hintLevel = max(
            SkillActivity::WRITING_HINT_MIN_LEVEL,
            min(SkillActivity::WRITING_HINT_MAX_LEVEL, (int)$hintLevel)
        );
        try {
            /** @var AiApiClient $client */
            $client = Yii::$app->get('aiApi');
            $response = $client->post(self::API_ENDPOINT, [
                'activity_type' => (string)$activity->activity_type,
                'level'         => (string)$activity->level,
                'source_text'   => (string)($content['source_text'] ?? ''),
                'prompt'        => (string)($content['prompt'] ?? ''),
                'focus_words'   => array_values((array)($content['focus_words'] ?? [])),
                'draft'         => trim((string)$draft),
                'hint_level'    => $hintLevel,
                'locale'        => $this->getSupportedLocale(),
            ]);
            $data = $response['data'] ?? [];
            if (is_array($data) && trim((string)($data['hint'] ?? '')) !== '') {
                return [
                    'level'  => $hintLevel,
                    'hint'   => trim((string)$data['hint']),
                    'source' => WritingAttempt::SOURCE_AI,
                ];
            }
        } catch (Throwable $exception) {
            Yii::warning([
                'message' => 'AI writing hint failed; using deterministic hint.',
                'error'   => $exception->getMessage(),
            ], __METHOD__);
        }

        return [
            'level'  => $hintLevel,
            'hint'   => $this->buildLocalHint($activity, $content, $hintLevel),
            'source' => WritingAttempt::SOURCE_LOCAL_FALLBACK,
        ];
    }

    /**
     * @param \common\models\SkillActivity $activity
     * @param array                        $content
     * @param                              $hintLevel
     * @return string
     */
    public function buildLocalHint(SkillActivity $activity, array $content, $hintLevel)
    {
        $focusWords = array_slice(array_values(array_filter(
            array_map('strval', (array)($content['focus_words'] ?? []))
        )), 0, self::MAX_FOCUS_WORDS);
        if ((int)$hintLevel === SkillActivity::WRITING_HINT_MIN_LEVEL) {
            return $focusWords
                ? Yii::t('app', 'Try using these key words: {words}.', ['words' => implode(', ', $focusWords)])
                : Yii::t('app', 'Identify the subject, main verb, and time marker before writing.');
        }

        $minimum = max(1, (int)($content['word_limit_min'] ?? 1));
        $maximum = max($minimum, (int)($content['word_limit_max'] ?? self::DEFAULT_MAX_WORDS));
        if ((int)$hintLevel === SkillActivity::WRITING_HINT_MIN_LEVEL + 1) {
            return $activity->activity_type === SkillActivity::TYPE_WRITING_PARAGRAPH
                ? Yii::t('app', 'Use three parts: a clear opening sentence, two supporting details, and a short closing idea. Aim for {min}–{max} words.', [
                    'min' => $minimum,
                    'max' => $maximum,
                ])
                : Yii::t('app', 'Build the sentence in this order: subject → frequency/time marker → main verb → object or detail.');
        }

        $reference = trim((string)($content['reference_answer'] ?? ''));
        $words = preg_split('/\s+/u', $reference) ?: [];
        $visible = [];
        foreach ($words as $index => $word) {
            $visible[] = $index % self::SCAFFOLD_VISIBLE_EVERY === 0 ? $word : '…';
        }
        $pattern = trim(implode(' ', array_slice($visible, 0, self::SCAFFOLD_MAX_WORDS)));

        return $pattern !== ''
            ? Yii::t('app', 'Use this partial structure, then complete it in your own words: {pattern}', ['pattern' => $pattern])
            : Yii::t('app', 'Write one idea at a time, then check verb tense, articles, spelling, capitalization, and punctuation.');
    }

    /**
     * @return string
     */
    private function getSupportedLocale()
    {
        return Yii::$app->language === 'en-US' ? 'en-US' : 'vi-VN';
    }
}
