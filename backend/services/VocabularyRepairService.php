<?php

namespace backend\services;

use common\components\AiApiClient;
use common\models\Course;
use common\models\Word;
use common\models\WordFrequency;
use Throwable;
use Yii;
use yii\base\Component;

/**
 * Coordinates course-wide vocabulary quality repair.
 */
class VocabularyRepairService extends Component
{
    /** @var VocabularySuggestionService */
    public $suggestionService;

    /** @var VocabularyPhoneticResolver */
    public $phoneticResolver;

    /** @var AiApiClient */
    public $aiApi;

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();
        $this->suggestionService = $this->suggestionService ?: new VocabularySuggestionService();
        $this->phoneticResolver  = $this->phoneticResolver ?: new VocabularyPhoneticResolver([
            'suggestionService' => $this->suggestionService,
        ]);
        $this->aiApi             = $this->aiApi ?: Yii::$app->get('aiApi');
    }

    /**
     * @param $courseId
     * @param $batchSize
     * @return \backend\services\VocabularyRepairReport
     * @throws \yii\db\Exception
     */
    public function repairCourse($courseId, $batchSize = 10)
    {
        $course = Course::findOne((int)$courseId);
        if ($course === null) {
            return VocabularyRepairReport::courseNotFound();
        }

        $words = $course->getWords()->orderBy(['word.word' => SORT_ASC])->all();
        $this->phoneticResolver->prepare($words);
        foreach ($words as $word) {
            $this->phoneticResolver->repairWord($word);
        }

        $invalid = array_values(array_filter($words, function (Word $word) {
            return $this->suggestionService->needsPhoneticRepair($word->phonetic)
                   || !$this->suggestionService->looksLikeVietnameseDefinition($word->definition);
        }));
        if (!$invalid) {
            return VocabularyRepairReport::clean();
        }

        $report    = new VocabularyRepairReport();
        $batchSize = max(1, min(15, (int)$batchSize));
        foreach (array_chunk($invalid, $batchSize) as $batch) {
            $this->repairBatch($course, $batch, $report);
        }
        $report->failedWords = array_values(array_unique($report->failedWords));
        return $report;
    }

    /**
     * @param \common\models\Course                    $course
     * @param array                                    $batch
     * @param \backend\services\VocabularyRepairReport $report
     * @return void
     */
    private function repairBatch(Course $course, array $batch, VocabularyRepairReport $report)
    {
        $candidatePool = [];
        foreach ($batch as $word) {
            $frequency       = WordFrequency::findOne([
                'word_id' => $word->id,
                'source'  => WordFrequency::SOURCE_SPOKEN_TV,
            ]);
            $candidatePool[] = [
                'word'           => $word->word,
                'definition'     => mb_substr((string)$word->definition, 0, 220, 'UTF-8'),
                'level'          => $frequency ? $frequency->frequency_level : 'B1',
                'frequency_rank' => $frequency && $frequency->frequency_rank
                    ? (int)$frequency->frequency_rank
                    : null,
                'source'         => 'course_repair',
            ];
        }

        try {
            $response = $this->aiApi->post('/api/v1/vocabulary/suggest', [
                'course'         => [
                    'id'          => (int)$course->id,
                    'title'       => (string)$course->title,
                    'description' => (string)$course->description,
                ],
                'topic'          => (string)($course->generation_topic ?: $course->title),
                'level'          => (string)($course->target_level ?: 'A1-C2'),
                'count'          => count($candidatePool),
                'locale'         => 'vi-VN',
                'candidate_pool' => $candidatePool,
            ]);
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            $report->failed += count($batch);
            foreach ($batch as $word) {
                $report->failedWords[] = $word->word;
            }
            return;
        }

        $suggestions = [];
        foreach (($response['data']['suggestions'] ?? []) as $suggestion) {
            $suggestions[mb_strtolower((string)($suggestion['word'] ?? ''), 'UTF-8')] = $suggestion;
        }
        foreach ($batch as $word) {
            $suggestion = $suggestions[mb_strtolower($word->word, 'UTF-8')] ?? null;
            if (!is_array($suggestion) || trim((string)($suggestion['definition_vi'] ?? '')) === '') {
                $this->markFailed($report, $word);
                continue;
            }
            $payload = [
                'word'         => $word->word,
                'phonetic'     => $word->phonetic,
                'definition'   => $word->definition,
                'definitionVi' => trim((string)$suggestion['definition_vi']),
                'audio'        => $word->audio,
                'example'      => $word->example,
            ];
            if ($this->suggestionService->repairWordFromSuggestion($word, $payload)
                && !$this->suggestionService->needsPhoneticRepair($word->phonetic)
                && $this->suggestionService->looksLikeVietnameseDefinition($word->definition)) {
                $report->repaired++;
            } else {
                $this->markFailed($report, $word);
            }
        }
    }

    /**
     * @param \backend\services\VocabularyRepairReport $report
     * @param \common\models\Word                      $word
     * @return void
     */
    private function markFailed(VocabularyRepairReport $report, Word $word)
    {
        $report->failed++;
        $report->failedWords[] = $word->word;
    }
}
