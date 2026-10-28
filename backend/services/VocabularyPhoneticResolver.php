<?php

namespace backend\services;

use common\models\Word;
use yii\base\Component;

/**
 * Resolves and repairs IPA/pinyin without coupling the workflow to a controller.
 */
class VocabularyPhoneticResolver extends Component
{
    /** @var VocabularySuggestionService */
    public $suggestionService;

    private $phoneticCache = [];

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();
        $this->suggestionService = $this->suggestionService ?: new VocabularySuggestionService();
    }

    /**
     * @param array $words
     * @return void
     */
    public function prepare(array $words)
    {
        $this->phoneticCache = [];
        $this->loadPhoneticCache();
        $this->prefetchPhonetics($words);
    }

    /**
     * @param \common\models\Word $word
     * @return void
     * @throws \yii\db\Exception
     */
    public function repairWord(Word $word)
    {
        $normalized = $this->suggestionService->normalizePhonetic($word->phonetic);
        if ($normalized !== '' && $this->suggestionService->needsPhoneticRepair($word->phonetic)) {
            $word->phonetic = $normalized;
            $word->save(false, ['phonetic', 'updated_at']);
        }
        if ($this->suggestionService->needsPhoneticRepair($word->phonetic)) {
            $fallback = $this->buildFallbackPhonetic($word->word);
            if ($fallback !== '') {
                $word->phonetic = $fallback;
                $word->save(false, ['phonetic', 'updated_at']);
            }
        }
        if ($this->suggestionService->needsPhoneticRepair($word->phonetic)
            && $this->suggestionService->looksLikeVietnameseDefinition($word->definition)) {
            $this->suggestionService->repairWordFromSuggestion($word, [
                'word'         => $word->word,
                'phonetic'     => $word->phonetic,
                'definition'   => $word->definition,
                'definitionVi' => $word->definition,
                'audio'        => $word->audio,
                'example'      => $word->example,
            ]);
        }
    }

    /**
     * @return void
     */
    private function loadPhoneticCache()
    {
        $rows = Word::find()
                    ->select(['word', 'phonetic'])
                    ->andWhere(['not', ['phonetic' => null]])
                    ->andWhere(['<>', 'phonetic', ''])
                    ->asArray()
                    ->all();
        foreach ($rows as $row) {
            $key = mb_strtolower(trim((string)$row['word']), 'UTF-8');
            if ($key !== '' && preg_match('/^[a-z]+(?:[\'’][a-z]+)?$/i', $key)) {
                $phonetic = $this->suggestionService->normalizePhonetic($row['phonetic']);
                if ($phonetic !== '') {
                    $this->phoneticCache[$key] = $phonetic;
                }
            }
        }
    }

    /**
     * @param array $words
     * @return void
     */
    private function prefetchPhonetics(array $words)
    {
        $tokens = [];
        foreach ($words as $word) {
            if (!$this->suggestionService->needsPhoneticRepair($word->phonetic)) {
                continue;
            }
            $text = trim((string)$word->word);
            if ($text === '' || preg_match('/[\x{3400}-\x{9FFF}]/u', $text)
                || $this->containsVietnameseCharacters($text)) {
                continue;
            }
            preg_match_all('/[a-z]+(?:[\'’][a-z]+)?|\d+(?:st|nd|rd|th)?/i', $text, $matches);
            foreach (($matches[0] ?? []) as $token) {
                foreach (preg_split('/\s+/', $this->normalizePronunciationToken($token)) as $part) {
                    $part = mb_strtolower(trim($part), 'UTF-8');
                    if ($part !== '' && !array_key_exists($part, $this->phoneticCache)) {
                        $tokens[$part] = true;
                    }
                }
            }
        }
        if (!$tokens) {
            return;
        }

        $dictionaryUrls = [];
        foreach (array_keys($tokens) as $token) {
            $dictionaryUrls[$token] = 'https://api.dictionaryapi.dev/api/v2/entries/en/' . rawurlencode($token);
        }
        foreach ($this->bulkGet($dictionaryUrls) as $token => $body) {
            $data     = json_decode($body, true);
            $phonetic = '';
            if (is_array($data) && !empty($data[0])) {
                $phonetic = $this->suggestionService->normalizePhonetic($data[0]['phonetic'] ?? '');
                if ($phonetic === '') {
                    foreach (($data[0]['phonetics'] ?? []) as $entry) {
                        $phonetic = $this->suggestionService->normalizePhonetic($entry['text'] ?? '');
                        if ($phonetic !== '') {
                            break;
                        }
                    }
                }
            }
            if ($phonetic !== '') {
                $this->phoneticCache[$token] = $phonetic;
                unset($tokens[$token]);
            }
        }

        $datamuseUrls = [];
        foreach (array_keys($tokens) as $token) {
            $datamuseUrls[$token] = 'https://api.datamuse.com/words?' . http_build_query([
                    'sp'  => $token,
                    'qe'  => 'sp',
                    'md'  => 'r',
                    'ipa' => 1,
                    'max' => 1,
                ]);
        }
        foreach ($this->bulkGet($datamuseUrls) as $token => $body) {
            $data     = json_decode($body, true);
            $phonetic = '';
            foreach (($data[0]['tags'] ?? []) as $tag) {
                if (strpos($tag, 'pron:') === 0) {
                    $phonetic = $this->suggestionService->normalizePhonetic(substr($tag, 5));
                    break;
                }
            }
            $this->phoneticCache[$token] = $phonetic;
        }
        foreach (array_keys($tokens) as $token) {
            if (!array_key_exists($token, $this->phoneticCache)) {
                $this->phoneticCache[$token] = '';
            }
        }
    }

    /**
     * @param array $urls
     * @param       $concurrency
     * @return array
     */
    private function bulkGet(array $urls, $concurrency = 12)
    {
        $results = [];
        foreach (array_chunk($urls, $concurrency, true) as $chunk) {
            $multi   = curl_multi_init();
            $handles = [];
            foreach ($chunk as $key => $url) {
                $handle = curl_init($url);
                curl_setopt_array($handle, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_TIMEOUT        => 6,
                    CURLOPT_USERAGENT      => 'EnglishWithHai/1.0 vocabulary-audit',
                ]);
                curl_multi_add_handle($multi, $handle);
                $handles[$key] = $handle;
            }
            do {
                $status = curl_multi_exec($multi, $active);
                if ($active) {
                    curl_multi_select($multi, 1.0);
                }
            } while ($active && $status === CURLM_OK);
            foreach ($handles as $key => $handle) {
                if (curl_getinfo($handle, CURLINFO_RESPONSE_CODE) === 200) {
                    $results[$key] = (string)curl_multi_getcontent($handle);
                }
                curl_multi_remove_handle($multi, $handle);
                curl_close($handle);
            }
            curl_multi_close($multi);
        }
        return $results;
    }

    /**
     * @param $text
     * @return string
     */
    private function buildFallbackPhonetic($text)
    {
        $text = trim((string)$text);
        if ($text === '') {
            return '';
        }
        if (preg_match('/[\x{3400}-\x{9FFF}].*\(([^()]*)\)\s*$/u', $text, $matches)) {
            return trim($matches[1]);
        }
        if ($this->containsVietnameseCharacters($text)) {
            return '';
        }
        preg_match_all('/[a-z]+(?:[\'’][a-z]+)?|\d+(?:st|nd|rd|th)?/i', $text, $matches);
        $tokens = $matches[0] ?? [];
        if (!$tokens) {
            return '';
        }
        $parts = [];
        foreach ($tokens as $token) {
            $lookup = $this->normalizePronunciationToken($token);
            if ($lookup === '') {
                return '';
            }
            foreach (preg_split('/\s+/', $lookup) as $lookupPart) {
                $phonetic = $this->resolveTokenPhonetic($lookupPart);
                if ($phonetic === '') {
                    return '';
                }
                $parts[] = $phonetic;
            }
        }
        return implode(' ', $parts);
    }

    /**
     * @param $token
     * @return mixed|string
     */
    private function resolveTokenPhonetic($token)
    {
        $key = mb_strtolower(trim((string)$token), 'UTF-8');
        if (array_key_exists($key, $this->phoneticCache)) {
            return $this->phoneticCache[$key];
        }
        $suggestion = $this->suggestionService->enrich([
            'word'         => $key,
            'phonetic'     => '',
            'definition'   => 'existing translation',
            'definitionVi' => 'đã có nghĩa',
            'audio'        => '',
            'example'      => '',
        ]);
        return $this->phoneticCache[$key] = $this->suggestionService->normalizePhonetic($suggestion['phonetic'] ?? '');
    }

    /**
     * @param $token
     * @return array|mixed|string|string[]
     */
    private function normalizePronunciationToken($token)
    {
        $token = mb_strtolower(trim((string)$token), 'UTF-8');
        if (!preg_match('/^(\d+)(st|nd|rd|th)?$/', $token, $matches)) {
            return str_replace('’', "'", $token);
        }
        $number    = (int)$matches[1];
        $ordinal   = $matches[2] ?? '';
        $cardinals = [
            0    => 'zero',
            1    => 'one',
            2    => 'two',
            3    => 'three',
            4    => 'four',
            5    => 'five',
            6    => 'six',
            7    => 'seven',
            8    => 'eight',
            9    => 'nine',
            10   => 'ten',
            11   => 'eleven',
            12   => 'twelve',
            13   => 'thirteen',
            14   => 'fourteen',
            15   => 'fifteen',
            16   => 'sixteen',
            17   => 'seventeen',
            18   => 'eighteen',
            19   => 'nineteen',
            20   => 'twenty',
            30   => 'thirty',
            40   => 'forty',
            50   => 'fifty',
            60   => 'sixty',
            70   => 'seventy',
            80   => 'eighty',
            90   => 'ninety',
            100  => 'hundred',
            1000 => 'thousand',
        ];
        $ordinals  = [
            1  => 'first',
            2  => 'second',
            3  => 'third',
            4  => 'fourth',
            5  => 'fifth',
            6  => 'sixth',
            7  => 'seventh',
            8  => 'eighth',
            9  => 'ninth',
            10 => 'tenth',
            11 => 'eleventh',
            12 => 'twelfth',
            13 => 'thirteenth',
            20 => 'twentieth',
            30 => 'thirtieth',
        ];
        if ($ordinal !== '' && isset($ordinals[$number])) {
            return $ordinals[$number];
        }
        return $this->numberToWords($number, $cardinals);
    }

    /**
     * @param $text
     * @return bool
     */
    private function containsVietnameseCharacters($text)
    {
        return (bool)preg_match('/[ăâđêôơưàáạảãầấậẩẫằắặẳẵèéẹẻẽềếệểễìíịỉĩòóọỏõồốộổỗờớợởỡùúụủũừứựửữỳýỵỷỹ]/iu',
            (string)$text);
    }

    /**
     * @param       $number
     * @param array $cardinals
     * @return mixed|string
     */
    private function numberToWords($number, array $cardinals)
    {
        if (isset($cardinals[$number])) {
            return $cardinals[$number];
        }
        if ($number < 100) {
            $tens = intdiv($number, 10) * 10;
            $ones = $number % 10;
            return isset($cardinals[$tens], $cardinals[$ones]) ? $cardinals[$tens] . ' ' . $cardinals[$ones] : '';
        }
        if ($number < 1000) {
            $hundreds  = intdiv($number, 100);
            $remainder = $number % 100;
            if (!isset($cardinals[$hundreds])) {
                return '';
            }
            return trim($cardinals[$hundreds] . ' hundred ' . ($remainder ? $this->numberToWords($remainder,
                    $cardinals) : ''));
        }
        if ($number < 10000) {
            $thousands = intdiv($number, 1000);
            $remainder = $number % 1000;
            if (!isset($cardinals[$thousands])) {
                return '';
            }
            return trim($cardinals[$thousands] . ' thousand ' . ($remainder ? $this->numberToWords($remainder,
                    $cardinals) : ''));
        }
        return '';
    }
}
