<?php

namespace backend\services;

use common\components\AiApiClient;
use common\models\Course;
use common\models\Word;
use common\models\WordFrequency;
use Throwable;
use Yii;
use yii\base\Component;
use yii\db\Query;
use yii\httpclient\Client;

/**
 * Builds a reviewable vocabulary shortlist from local frequency data, Datamuse,
 * and (when available) the private AI vocabulary-ranking endpoint.
 */
class VocabularySuggestionService extends Component
{
    private const MAX_CANDIDATES = 300;

    /** @var AiApiClient|null */
    public $aiApi;

    /** @var Client|null */
    public $httpClient;

    /** @var string */
    public $datamuseEndpoint = 'https://api.datamuse.com/words';

    /** @var string */
    public $dictionaryEndpoint = 'https://api.dictionaryapi.dev/api/v2/entries/en/';

    /** @var int */
    public $timeout = 6;

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();
        $this->aiApi      = $this->aiApi ?: Yii::$app->get('aiApi');
        $this->httpClient = $this->httpClient ?: new Client();

        $config                   = Yii::$app->params['vocabularySuggestions'] ?? [];
        $this->datamuseEndpoint   = (string)($config['datamuseEndpoint'] ?? $this->datamuseEndpoint);
        $this->dictionaryEndpoint = (string)($config['dictionaryEndpoint'] ?? $this->dictionaryEndpoint);
        $this->timeout            = max(2, min(15, (int)($config['timeout'] ?? $this->timeout)));
    }

    /**
     * @return array{items: array, meta: array}
     */
    public function suggest(Course $course, $topic, $level, $limit)
    {
        $topic = trim((string)$topic);
        if ($topic === '') {
            $topic = trim($course->getLocalizedTitle() . ' ' . $course->getLocalizedDescription());
        }
        $level           = $this->normalizeLevelRange($level);
        $limit           = max(5, min(50, (int)$limit));
        $normalizedTopic = $this->normalizeTopicForEnglishSource($topic, $course);

        $items             = $this->getLocalCandidates($course, $topic, $normalizedTopic, $level);
        $externalAvailable = false;
        try {
            $external          = $this->getDatamuseCandidates($normalizedTopic, $level, max(80, $limit * 5));
            $externalAvailable = !empty($external);
            $items             = $this->mergeCandidates($items, $external);
        } catch (Throwable $exception) {
            Yii::warning(['message' => $exception->getMessage(), 'topic' => $normalizedTopic], __METHOD__);
        }

        $courseWordIds = array_fill_keys(array_map('intval', $course->getWords()->select('word.id')->column()), true);
        $items         = array_values(array_filter($items, static function ($item) use ($courseWordIds) {
            return empty($item['existingId']) || !isset($courseWordIds[(int)$item['existingId']]);
        }));

        usort($items, static function ($left, $right) {
            return ($right['score'] <=> $left['score']) ?: strcasecmp($left['word'], $right['word']);
        });
        $items = array_slice($items, 0, self::MAX_CANDIDATES);

        $aiUsed = false;
        try {
            $ranked = $this->rankWithAi($course, $topic, $level, $limit, $items);
            if (!empty($ranked)) {
                $items  = $ranked;
                $aiUsed = true;
            }
        } catch (Throwable $exception) {
            Yii::warning(['message' => $exception->getMessage(), 'courseId' => $course->id], __METHOD__);
        }

        $items = array_slice($items, 0, $limit);
        foreach ($items as &$item) {
            $item['key']        = substr(hash('sha256', $course->id . '|' . mb_strtolower($item['word'], 'UTF-8')), 0,
                24);
            $item['phonetic']   = $this->normalizePhonetic($item['phonetic'] ?? '');
            $item['reviewable'] = trim((string)($item['definitionVi'] ?? '')) !== ''
                                  || $this->looksLikeVietnameseDefinition($item['definition'] ?? '');
        }
        unset($item);

        return [
            'items' => $items,
            'meta'  => [
                'topic'           => $topic,
                'normalizedTopic' => $normalizedTopic,
                'level'           => $level,
                'requestedCount'  => $limit,
                'aiUsed'          => $aiUsed,
                'datamuseUsed'    => $externalAvailable,
                'generatedAt'     => time(),
            ],
        ];
    }

    /**
     * Enriches a new external word without replacing reviewed suggestion data.
     */
    public function enrich(array $suggestion)
    {
        $needsPhonetic   = !$this->isUsablePhonetic($suggestion['phonetic'] ?? '');
        $needsAudio      = trim((string)($suggestion['audio'] ?? '')) === '';
        $needsDefinition = trim((string)($suggestion['definitionVi'] ?? '')) === '';
        if (!$needsPhonetic && !$needsDefinition) {
            return $suggestion;
        }

        try {
            $response = $this->httpClient->createRequest()
                                         ->setMethod('GET')
                                         ->setUrl($this->dictionaryEndpoint . rawurlencode(mb_strtolower($suggestion['word'],
                                                 'UTF-8')))
                                         ->setOptions(['timeout' => min(4, $this->timeout), 'followLocation' => false])
                                         ->send();
            if ($response->isOk && is_array($response->data) && !empty($response->data[0])) {
                $entry = $response->data[0];
                if ($needsPhonetic) {
                    $dictionaryPhonetic = $this->normalizePhonetic($entry['phonetic'] ?? '');
                    if ($dictionaryPhonetic !== '') {
                        $suggestion['phonetic'] = $dictionaryPhonetic;
                    }
                }
                if ($needsDefinition) {
                    foreach (($entry['meanings'] ?? []) as $meaning) {
                        $definition = trim((string)($meaning['definitions'][0]['definition'] ?? ''));
                        if ($definition !== '') {
                            $suggestion['definition'] = $definition;
                            $suggestion['example']    = trim((string)($meaning['definitions'][0]['example'] ?? ''));
                            break;
                        }
                    }
                }
                foreach (($entry['phonetics'] ?? []) as $phonetic) {
                    if (!empty($phonetic['audio'])) {
                        $suggestion['audio'] = strpos($phonetic['audio'], '//') === 0
                            ? 'https:' . $phonetic['audio']
                            : $phonetic['audio'];
                        break;
                    }
                }
            }
        } catch (Throwable $exception) {
            Yii::warning(['message' => $exception->getMessage(), 'word' => $suggestion['word'] ?? null], __METHOD__);
        }

        if ($this->normalizePhonetic($suggestion['phonetic'] ?? '') === '') {
            $fallbackPhonetic = $this->lookupDatamusePhonetic($suggestion['word'] ?? '');
            if ($fallbackPhonetic !== '') {
                $suggestion['phonetic'] = $fallbackPhonetic;
            }
        }

        return $suggestion;
    }

    /**
     * Repairs imported ARPAbet/English fallback data without overwriting reviewed Vietnamese data.
     */
    public function repairWordFromSuggestion(Word $word, array $suggestion)
    {
        $suggestion        = $this->enrich($suggestion);
        $changed           = false;
        $currentPhonetic   = $this->normalizePhonetic($word->phonetic);
        $suggestedPhonetic = $this->normalizePhonetic($suggestion['phonetic'] ?? '');
        if ($currentPhonetic !== '' && trim((string)$word->phonetic, " /[]") !== $currentPhonetic) {
            $word->phonetic = $currentPhonetic;
            $changed        = true;
        } elseif ($currentPhonetic === '' && $suggestedPhonetic !== '') {
            $word->phonetic = $suggestedPhonetic;
            $changed        = true;
        }
        $definitionVi = trim((string)($suggestion['definitionVi'] ?? ''));
        if (!$this->looksLikeVietnameseDefinition($word->definition) && $definitionVi !== '') {
            $word->definition = $definitionVi;
            $changed          = true;
        }
        if (trim((string)$word->audio) === '' && !empty($suggestion['audio'])) {
            $word->audio = mb_substr(trim((string)$suggestion['audio']), 0, 255, 'UTF-8');
            $changed     = true;
        }
        return !$changed || $word->save(false, ['phonetic', 'definition', 'audio', 'updated_at']);
    }

    private function getLocalCandidates(Course $course, $topic, $englishTopic, $level)
    {
        $rows = (new Query())
            ->select([
                'word.id',
                'word.word',
                'word.phonetic',
                'word.definition',
                'word.audio',
                'word.example',
                'frequency.frequency_rank',
                'frequency.frequency_level',
            ])
            ->from(['word' => Word::tableName()])
            ->leftJoin(['frequency' => WordFrequency::tableName()],
                'frequency.word_id = word.id AND frequency.source = :source',
                [':source' => WordFrequency::SOURCE_SPOKEN_TV])
            ->where([
                'not in',
                'word.id',
                (new Query())
                    ->select('word_id')->from('{{%course_word}}')->where(['course_id' => $course->id]),
            ])
            ->orderBy(new \yii\db\Expression('CASE WHEN frequency.frequency_rank IS NULL THEN 1 ELSE 0 END ASC'))
            ->addOrderBy([
                'frequency.frequency_rank' => SORT_ASC,
                'word.id'                  => SORT_ASC,
            ])
            ->limit(self::MAX_CANDIDATES)
            ->all();

        $keywords = $this->keywords($topic . ' ' . $englishTopic . ' ' . $course->title . ' ' . $course->description);
        $isBasic  = $this->isBasicTopic($topic . ' ' . $englishTopic . ' ' . $course->title);
        $result   = [];
        foreach ($rows as $row) {
            $rank     = $row['frequency_rank'] === null ? null : (int)$row['frequency_rank'];
            $score    = $rank === null ? 5 : 50 + max(0, 35 - ($rank / 150));
            $haystack = mb_strtolower($row['word'] . ' ' . $row['definition'], 'UTF-8');
            $matches  = 0;
            foreach ($keywords as $keyword) {
                if (mb_strpos($haystack, $keyword, 0, 'UTF-8') !== false) {
                    $matches++;
                }
            }
            $score += min(30, $matches * 8);
            if (!$isBasic && $matches === 0) {
                $score -= 25;
            }
            $score -= $this->levelDistance((string)($row['frequency_level'] ?: 'C2'), $level) * 6;

            $result[] = [
                'existingId'    => (int)$row['id'],
                'word'          => (string)$row['word'],
                'phonetic'      => (string)$row['phonetic'],
                'definition'    => (string)$row['definition'],
                'audio'         => (string)$row['audio'],
                'example'       => (string)$row['example'],
                'definitionVi'  => '',
                'level'         => (string)($row['frequency_level'] ?: 'C2'),
                'frequencyRank' => $rank,
                'score'         => round($score, 2),
                'source'        => 'local_frequency',
                'sourceRef'     => $rank === null ? null : 'spoken-tv:' . $rank,
                'reason'        => $matches > 0 ? Yii::t('app', 'Matches the course topic') : Yii::t('app',
                    'Common spoken vocabulary'),
            ];
        }
        return $result;
    }

    private function getDatamuseCandidates($topic, $level, $limit)
    {
        $response = $this->httpClient->createRequest()
                                     ->setMethod('GET')
                                     ->setUrl($this->datamuseEndpoint)
                                     ->setData([
                                         'ml'     => $topic,
                                         'topics' => implode(',', array_slice($this->keywords($topic), 0, 5)),
                                         'md'     => 'dfpr',
                                         'ipa'    => 1,
                                         'max'    => min(1000, $limit),
                                     ])
                                     ->setOptions(['timeout' => $this->timeout, 'followLocation' => false])
                                     ->send();
        if (!$response->isOk || !is_array($response->data)) {
            throw new \RuntimeException('Datamuse vocabulary source is unavailable.');
        }

        $existing = [];
        foreach (Word::find()->select(['id', 'word'])->asArray()->all() as $word) {
            $existing[mb_strtolower(trim($word['word']), 'UTF-8')] = (int)$word['id'];
        }

        $result = [];
        foreach ($response->data as $index => $row) {
            $word = trim((string)($row['word'] ?? ''));
            if (!$this->isValidCandidate($word)) {
                continue;
            }
            $tags           = is_array($row['tags'] ?? null) ? $row['tags'] : [];
            $frequency      = $this->tagNumber($tags, 'f:');
            $phonetic       = $this->normalizePhonetic($this->tagValue($tags, 'pron:'));
            $candidateLevel = $this->levelForFrequency($frequency);
            $definitions    = is_array($row['defs'] ?? null) ? $row['defs'] : [];
            $definition     = isset($definitions[0])
                ? trim((string)preg_replace('/^[a-z]+\t/i', '', $definitions[0]))
                : '';
            $normalized     = mb_strtolower($word, 'UTF-8');
            $score          = 85 - min(45, $index / 4) + min(25, log(max(1, $frequency + 1), 2));
            $score          -= $this->levelDistance($candidateLevel, $level) * 6;

            $result[] = [
                'existingId'          => $existing[$normalized] ?? null,
                'word'                => $word,
                'phonetic'            => $phonetic,
                'definition'          => $definition,
                'audio'               => '',
                'example'             => '',
                'definitionVi'        => '',
                'level'               => $candidateLevel,
                'frequencyRank'       => null,
                'frequencyPerMillion' => $frequency,
                'score'               => round($score, 2),
                'source'              => 'datamuse',
                'sourceRef'           => 'datamuse:' . rawurlencode($word),
                'reason'              => Yii::t('app', 'Related to “{topic}”', ['topic' => $topic]),
            ];
        }
        return $result;
    }

    private function rankWithAi(Course $course, $topic, $level, $limit, array $items)
    {
        if (!$this->aiApi instanceof AiApiClient || !$this->aiApi->isConfigured() || !$items) {
            return [];
        }

        $byWord = [];
        foreach ($items as $item) {
            $byWord[mb_strtolower($item['word'], 'UTF-8')] = $item;
        }
        $ranked          = [];
        $candidateChunks = array_chunk(array_slice($items, 0, 200), 60);
        foreach ($candidateChunks as $candidateChunk) {
            $remaining = $limit - count($ranked);
            if ($remaining <= 0) {
                break;
            }
            $pool = [];
            foreach ($candidateChunk as $item) {
                $pool[] = [
                    'word'           => $item['word'],
                    'definition'     => mb_substr((string)$item['definition'], 0, 220, 'UTF-8'),
                    'level'          => $item['level'],
                    'frequency_rank' => $item['frequencyRank'],
                    'source'         => $item['source'],
                ];
            }
            try {
                $response = $this->aiApi->post('/api/v1/vocabulary/suggest', [
                    'course'         => [
                        'id'          => (int)$course->id,
                        'title'       => (string)$course->title,
                        'description' => (string)$course->description,
                    ],
                    'topic'          => $topic,
                    'level'          => $level,
                    'count'          => min(15, $remaining, count($pool)),
                    'locale'         => 'vi-VN',
                    'candidate_pool' => $pool,
                ]);
            } catch (Throwable $exception) {
                if (!$ranked) {
                    throw $exception;
                }
                Yii::warning(['message' => $exception->getMessage(), 'rankedCount' => count($ranked)], __METHOD__);
                break;
            }
            $suggestions = $response['data']['suggestions'] ?? [];
            if (!is_array($suggestions)) {
                continue;
            }
            foreach ($suggestions as $suggestion) {
                $word = is_array($suggestion) ? ($suggestion['word'] ?? '') : $suggestion;
                $key  = mb_strtolower(trim((string)$word), 'UTF-8');
                if ($key === '' || !isset($byWord[$key])) {
                    continue;
                }
                $item = $byWord[$key];
                if (is_array($suggestion)) {
                    $item['definitionVi'] = trim((string)($suggestion['definition_vi'] ?? ''));
                    $item['reason']       = trim((string)($suggestion['reason'] ?? $item['reason']));
                }
                if ($item['definitionVi'] === '') {
                    continue;
                }
                $item['source'] .= '+ai_ranked';
                $ranked[]       = $item;
                unset($byWord[$key]);
            }
        }
        return $ranked;
    }

    private function mergeCandidates(array $local, array $external)
    {
        $merged = [];
        foreach (array_merge($local, $external) as $item) {
            $key = mb_strtolower(trim($item['word']), 'UTF-8');
            if (!isset($merged[$key])) {
                $merged[$key] = $item;
                continue;
            }
            if ($item['score'] > $merged[$key]['score']) {
                $item['existingId'] = $item['existingId'] ?: $merged[$key]['existingId'];
                $item['definition'] = $item['definition'] ?: $merged[$key]['definition'];
                $item['phonetic']   = $item['phonetic'] ?: $merged[$key]['phonetic'];
                $merged[$key]       = $item;
            } else {
                $merged[$key]['score']  = max($merged[$key]['score'], $item['score'] + 8);
                $merged[$key]['source'] .= '+' . $item['source'];
            }
        }
        return array_values($merged);
    }

    private function normalizeTopicForEnglishSource($topic, Course $course)
    {
        $normalized = mb_strtolower($topic . ' ' . $course->title, 'UTF-8');
        $map        = [
            'cuộc sống'           => 'daily life family home food work shopping',
            'cơ bản'              => 'basic everyday english daily life',
            'giao tiếp'           => 'daily conversation communication',
            'công sở'             => 'office workplace business',
            'công nghệ thông tin' => 'information technology software programming',
            'cntt'                => 'information technology software programming',
            'y khoa'              => 'medicine healthcare hospital',
            'bác sĩ'              => 'medicine healthcare hospital',
            'kế toán'             => 'accounting finance business',
            'du lịch'             => 'travel tourism airport hotel',
            'ielts'               => 'academic english education research',
            'tiếng Trung'         => 'Chinese language daily life',
        ];
        foreach ($map as $needle => $replacement) {
            if (mb_strpos($normalized, mb_strtolower($needle, 'UTF-8'), 0, 'UTF-8') !== false) {
                return $replacement;
            }
        }
        return preg_match('/[a-z]{3}/i', $topic) ? $topic : 'daily life english';
    }

    private function keywords($value)
    {
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string)$value, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY);
        $stop   = [
            'the',
            'and',
            'for',
            'with',
            'english',
            'course',
            'khóa',
            'học',
            'tiếng',
            'từ',
            'vựng',
            'các',
            'cho',
            'trong',
            'một',
        ];
        return array_values(array_unique(array_filter($tokens, static function ($token) use ($stop) {
            return mb_strlen($token, 'UTF-8') >= 3 && !in_array($token, $stop, true);
        })));
    }

    private function isBasicTopic($value)
    {
        $value = mb_strtolower($value, 'UTF-8');
        foreach (['basic', 'everyday', 'daily life', 'cơ bản', 'thông dụng'] as $needle) {
            if (mb_strpos($value, $needle, 0, 'UTF-8') !== false) {
                return true;
            }
        }
        return false;
    }

    private function isValidCandidate($word)
    {
        return mb_strlen($word, 'UTF-8') >= 2
               && mb_strlen($word, 'UTF-8') <= 60
               && preg_match("/^[a-z][a-z '\\-]*$/i", $word)
               && substr_count($word, ' ') <= 2;
    }

    private function tagValue(array $tags, $prefix)
    {
        foreach ($tags as $tag) {
            if (strpos((string)$tag, $prefix) === 0) {
                return trim(substr((string)$tag, strlen($prefix)));
            }
        }
        return '';
    }

    private function tagNumber(array $tags, $prefix)
    {
        return (float)$this->tagValue($tags, $prefix);
    }

    private function levelForFrequency($frequency)
    {
        if ($frequency >= 50) {
            return 'A1';
        }
        if ($frequency >= 20) {
            return 'A2';
        }
        if ($frequency >= 5) {
            return 'B1';
        }
        if ($frequency >= 1) {
            return 'B2';
        }
        if ($frequency >= .1) {
            return 'C1';
        }
        return 'C2';
    }

    private function levelDistance($actual, $requested)
    {
        $levels      = array_flip(WordFrequency::getLevels());
        $actualIndex = $levels[$actual] ?? 5;
        $bounds      = explode('-', $this->normalizeLevelRange($requested), 2);
        $minimum     = $levels[$bounds[0]] ?? 1;
        $maximum     = $levels[$bounds[1] ?? $bounds[0]] ?? $minimum;
        if ($actualIndex < $minimum) {
            return $minimum - $actualIndex;
        }
        if ($actualIndex > $maximum) {
            return $actualIndex - $maximum;
        }
        return 0;
    }

    private function normalizeLevelRange($level)
    {
        $level  = strtoupper(trim((string)$level));
        $levels = array_flip(WordFrequency::getLevels());
        if (isset($levels[$level])) {
            return $level;
        }
        if (preg_match('/^(A1|A2|B1|B2|C1|C2)-(A1|A2|B1|B2|C1|C2)$/', $level, $matches)
            && $levels[$matches[1]] <= $levels[$matches[2]]) {
            return $matches[1] . '-' . $matches[2];
        }
        return 'A2-C2';
    }

    public function normalizePhonetic($phonetic)
    {
        $phonetic = trim((string)$phonetic, " \t\n\r\0\x0B/[]");
        if ($phonetic === '') {
            return '';
        }
        if (preg_match('/^(?:[A-Z]{1,4}[0-2]?)(?:\s+[A-Z]{1,4}[0-2]?)+$/', $phonetic)) {
            return $this->arpabetToIpa($phonetic);
        }
        return $phonetic;
    }

    public function needsPhoneticRepair($phonetic)
    {
        $raw        = trim((string)$phonetic, " \t\n\r\0\x0B/[]");
        $normalized = $this->normalizePhonetic($phonetic);
        return $normalized === '' || $raw !== $normalized;
    }

    private function isUsablePhonetic($phonetic)
    {
        return $this->normalizePhonetic($phonetic) !== '';
    }

    public function looksLikeVietnameseDefinition($definition)
    {
        $definition = mb_strtolower(trim((string)$definition), 'UTF-8');
        if ($definition === '' || mb_strpos($definition, 'nghĩa của từ', 0, 'UTF-8') === 0) {
            return false;
        }
        $plainVietnameseDefinitions = [
            'theo',
            'sau',
            'sau khi',
            'sau, sau khi.',
            'xung quanh',
            'xung quanh, xung quanh.',
            'anh em',
            'anh em (nam).',
            'tham gia',
            'nhanh',
            'an ninh',
            'vai',
            'da',
            'con trai',
            'tivi',
            'ti vi',
            'sai',
            'no',
        ];
        if (in_array($definition, $plainVietnameseDefinitions, true)) {
            return true;
        }
        if (mb_strpos($definition, '&', 0, 'UTF-8') === false
            && preg_match_all('/[\p{L}\p{N}]+/u', $definition) <= 2) {
            return true;
        }
        return preg_match('/[ăâđêôơưàáạảãầấậẩẫằắặẳẵèéẹẻẽềếệểễìíịỉĩòóọỏõồốộổỗờớợởỡùúụủũừứựửữỳýỵỷỹ]/u', $definition)
               || preg_match('/\b(của|và|là|một|các|trong|được|người|máy|học|dữ liệu|khả năng)\b/u', $definition);
    }

    private function lookupDatamusePhonetic($word)
    {
        $word = trim((string)$word);
        if ($word === '') {
            return '';
        }
        try {
            $response = $this->httpClient->createRequest()
                                         ->setMethod('GET')
                                         ->setUrl($this->datamuseEndpoint)
                                         ->setData([
                                             'sp'  => mb_strtolower($word, 'UTF-8'),
                                             'qe'  => 'sp',
                                             'md'  => 'r',
                                             'ipa' => 1,
                                             'max' => 1,
                                         ])
                                         ->setOptions(['timeout' => $this->timeout, 'followLocation' => false])
                                         ->send();
            if (!$response->isOk || !is_array($response->data) || empty($response->data[0]['tags'])) {
                return '';
            }
            return $this->normalizePhonetic($this->tagValue($response->data[0]['tags'], 'pron:'));
        } catch (Throwable $exception) {
            Yii::warning(['message' => $exception->getMessage(), 'word' => $word], __METHOD__);
            return '';
        }
    }

    private function arpabetToIpa($phonetic)
    {
        $map    = [
            'AA' => 'ɑ',
            'AE' => 'æ',
            'AH' => 'ʌ',
            'AO' => 'ɔ',
            'AW' => 'aʊ',
            'AY' => 'aɪ',
            'B'  => 'b',
            'CH' => 'tʃ',
            'D'  => 'd',
            'DH' => 'ð',
            'EH' => 'ɛ',
            'ER' => 'ɜr',
            'EY' => 'eɪ',
            'F'  => 'f',
            'G'  => 'ɡ',
            'HH' => 'h',
            'IH' => 'ɪ',
            'IY' => 'i',
            'JH' => 'dʒ',
            'K'  => 'k',
            'L'  => 'l',
            'M'  => 'm',
            'N'  => 'n',
            'NG' => 'ŋ',
            'OW' => 'oʊ',
            'OY' => 'ɔɪ',
            'P'  => 'p',
            'R'  => 'r',
            'S'  => 's',
            'SH' => 'ʃ',
            'T'  => 't',
            'TH' => 'θ',
            'UH' => 'ʊ',
            'UW' => 'u',
            'V'  => 'v',
            'W'  => 'w',
            'Y'  => 'j',
            'Z'  => 'z',
            'ZH' => 'ʒ',
        ];
        $result = '';
        foreach (preg_split('/\s+/', trim($phonetic)) as $token) {
            $stress = null;
            if (preg_match('/^([A-Z]+)([0-2])$/', $token, $matches)) {
                $token  = $matches[1];
                $stress = $matches[2];
            }
            $sound = $map[$token] ?? '';
            if ($token === 'AH' && $stress === '0') {
                $sound = 'ə';
            } elseif ($token === 'ER' && $stress === '0') {
                $sound = 'ər';
            }
            $result .= $sound;
        }
        return $result;
    }
}
