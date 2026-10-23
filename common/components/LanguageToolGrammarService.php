<?php

namespace common\components;

use RuntimeException;
use Yii;
use yii\httpclient\Client;

/**
 * Checks English grammar through a LanguageTool HTTP server.
 */
class LanguageToolGrammarService implements GrammarCheckerInterface
{
    private const ISSUE_PENALTIES = [
        'grammar'          => 0.25,
        'misspelling'      => 0.15,
        'typographical'    => 0.08,
        'duplication'      => 0.12,
        'style'            => 0.08,
        'locale-violation' => 0.08,
    ];

    /** @var string */
    private $endpoint;

    /** @var int */
    private $timeout;

    /**
     * @param string $endpoint
     * @param int    $timeout
     */
    public function __construct($endpoint, $timeout = 2)
    {
        $this->endpoint = $endpoint;
        $this->timeout  = $timeout;
    }

    /**
     * {@inheritdoc}
     */
    public function analyze(string $answer, string $reference): array
    {
        $response = (new Client())->createRequest()
            ->setMethod('POST')
            ->setUrl($this->endpoint)
            ->setFormat(Client::FORMAT_URLENCODED)
            ->setData([
                'language' => 'en-US',
                'text'     => $answer,
            ])
            ->setOptions([
                'timeout'       => $this->timeout,
                'userAgent'     => 'EnglishWithHai/1.0',
                'followLocation' => false,
            ])
            ->send();

        if (!$response->isOk) {
            throw new RuntimeException('LanguageTool returned HTTP ' . $response->statusCode . '.');
        }

        $matches = $response->data['matches'] ?? null;
        if (!is_array($matches)) {
            throw new RuntimeException('LanguageTool returned an invalid response.');
        }

        $issues  = [];
        $penalty = 0.0;
        foreach ($matches as $match) {
            $issueType = $match['rule']['issueType'] ?? 'other';
            $penalty  += self::ISSUE_PENALTIES[$issueType] ?? 0.10;
            $issues[]  = $this->buildIssueMessage($answer, $match, $issueType);
        }

        return [
            'score'        => max(0.0, 1.0 - min(1.0, $penalty)),
            'issues'       => array_slice(array_values(array_unique($issues)), 0, 4),
            'missingWords' => [],
            'source'       => 'language-tool',
        ];
    }

    /**
     * @param string $answer
     * @param array  $match
     * @param string $issueType
     * @return string
     */
    private function buildIssueMessage($answer, array $match, $issueType)
    {
        $offset       = (int)($match['offset'] ?? 0);
        $length       = max(1, (int)($match['length'] ?? 1));
        $text         = trim(mb_substr($answer, $offset, $length, 'UTF-8'));
        $replacements = array_slice(array_filter(array_map(static function ($replacement) {
            return trim((string)($replacement['value'] ?? ''));
        }, $match['replacements'] ?? [])), 0, 3);

        if ($text === '') {
            $text = Yii::t('app', 'this position');
        }

        $message = $issueType === 'misspelling'
            ? Yii::t('app', 'Check the spelling near "{text}".', ['text' => $text])
            : Yii::t('app', 'Check the grammar near "{text}".', ['text' => $text]);

        if ($replacements) {
            $message .= ' ' . Yii::t('app', 'Suggested correction: {suggestions}.', [
                'suggestions' => implode(', ', $replacements),
            ]);
        }

        return $message;
    }
}
