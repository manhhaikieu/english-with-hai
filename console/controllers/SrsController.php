<?php

namespace console\controllers;

use backend\services\VocabularyLibraryMaintenanceService;
use Yii;
use yii\console\Controller;
use yii\helpers\Console;
use common\models\Word;

/**
 * SrsController handles console commands for Spaced Repetition System (SRS),
 * such as synchronizing vocabulary data from dictionary APIs.
 */
class SrsController extends Controller
{
    /**
     * Adds an explicit browser/device TTS fallback for words without a stable
     * recorded-audio URL. Orphan cleanup is opt-in because it deletes records.
     *
     * Run in console: php yii srs/ensure-pronunciation-coverage
     */
    public function actionEnsurePronunciationCoverage($cleanupHeadings = 0)
    {
        $service      = new VocabularyLibraryMaintenanceService();
        $deleted      = (int)$cleanupHeadings === 1 ? $service->removeOrphanSectionHeadings() : 0;
        $audioUpdated = $service->addSynthesizedAudioFallbacks();

        if ((int)$cleanupHeadings === 1) {
            $this->stdout("Removed {$deleted} orphan section headings.\n", Console::FG_YELLOW);
        }
        $this->stdout("Added synthesized-audio fallback to {$audioUpdated} words.\n", Console::FG_GREEN);
        return self::EXIT_CODE_NORMAL;
    }

    /**
     * Synchronizes empty phonetic and audio fields for all words in the database
     * by querying the Free Dictionary API dynamically.
     *
     * Run in console:
     * php yii srs/sync
     */
    public function actionSync()
    {
        // Fetch words that lack phonetics OR audio files
        $words = Word::find()
                     ->where([
                         'or',
                         ['phonetic' => null],
                         ['phonetic' => ''],
                         ['audio' => null],
                         ['audio' => ''],
                     ])
                     ->all();

        $total = count($words);
        if ($total === 0) {
            $this->stdout(Yii::t('app', 'All words in the database already have phonetics and audio.') . PHP_EOL,
                Console::FG_GREEN);
            return self::EXIT_CODE_NORMAL;
        }

        $this->stdout(Yii::t('app', 'Starting synchronization of {total} words from the Dictionary API...', [
                'total' => $total,
            ]) . PHP_EOL, Console::FG_CYAN);

        $successCount = 0;
        $failCount    = 0;

        foreach ($words as $index => $wordModel) {
            $word = trim($wordModel->word);
            $num  = $index + 1;
            $this->stdout(Yii::t('app', '[{current}/{total}] Processing word: {word}...', [
                    'current' => $num,
                    'total'   => $total,
                    'word'    => $word,
                ]) . ' ');

            // Query Free Dictionary API
            $apiUrl = "https://api.dictionaryapi.dev/api/v2/entries/en/" . rawurlencode(strtolower($word));

            $retryCount = 0;
            $maxRetries = 3;
            $isDone     = false;
            $response   = null;
            $httpCode   = 0;

            while ($retryCount < $maxRetries && !$isDone) {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $apiUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($httpCode === 429) {
                    $retryCount++;
                    $this->stdout(Yii::t('app', '[Rate Limit 429] Retrying in 4 seconds ({retry}/{max})...', [
                            'retry' => $retryCount,
                            'max'   => $maxRetries,
                        ]) . PHP_EOL, Console::FG_YELLOW);
                    sleep(4);
                } else {
                    $isDone = true;
                }
            }

            if ($httpCode === 200 && !empty($response)) {
                $data = json_decode($response, true);
                if (is_array($data) && isset($data[0])) {
                    $entry = $data[0];

                    // 1. Extract Phonetics
                    $phonetic = $entry['phonetic'] ?? null;
                    if (empty($phonetic) && !empty($entry['phonetics'])) {
                        foreach ($entry['phonetics'] as $ph) {
                            if (!empty($ph['text'])) {
                                $phonetic = $ph['text'];
                                break;
                            }
                        }
                    }
                    // Clean up phonetic slashes if returned from API
                    if ($phonetic) {
                        $phonetic = trim($phonetic, '/');
                    }

                    // 2. Extract Audio URL
                    $audio = null;
                    if (!empty($entry['phonetics'])) {
                        foreach ($entry['phonetics'] as $ph) {
                            if (!empty($ph['audio'])) {
                                $audio = $ph['audio'];
                                break;
                            }
                        }
                    }

                    // Update word model
                    if ($phonetic) {
                        $wordModel->phonetic = $phonetic;
                    }
                    if ($audio) {
                        $wordModel->audio = $audio;
                    }

                    if ($wordModel->save()) {
                        $this->stdout(Yii::t('app', 'Success! [Phonetic: {phonetic}, Audio: {audio}]', [
                                'phonetic' => $phonetic ? "/$phonetic/" : 'N/A',
                                'audio'    => $audio ? Yii::t('app', 'Yes') : Yii::t('app', 'No'),
                            ]) . PHP_EOL, Console::FG_GREEN);
                        $successCount++;
                    } else {
                        $this->stdout(Yii::t('app', 'Database save error: {errors}', [
                                'errors' => json_encode($wordModel->errors),
                            ]) . PHP_EOL, Console::FG_RED);
                        $failCount++;
                    }
                } else {
                    $this->stdout(Yii::t('app', 'No suitable data structure was found.') . PHP_EOL, Console::FG_YELLOW);
                    $failCount++;
                }
            } elseif ($httpCode === 404) {
                $this->stdout(Yii::t('app', 'The word was not found in the Dictionary API.') . PHP_EOL,
                    Console::FG_YELLOW);
                $failCount++;
            } else {
                $this->stdout(Yii::t('app', 'API connection error (HTTP {code}).', [
                        'code' => $httpCode,
                    ]) . PHP_EOL, Console::FG_RED);
                $failCount++;
            }

            // Respect API rate limits, dynamic spacing
            usleep(350000); // 0.35s sleep to be safer against rate-limiting

        }

        $this->stdout("\n-----------------------------------------\n", Console::FG_CYAN);
        $this->stdout(Yii::t('app', 'Synchronization completed!') . PHP_EOL, Console::FG_CYAN);
        $this->stdout(Yii::t('app', 'Successful: {count} words.', ['count' => $successCount]) . PHP_EOL,
            Console::FG_GREEN);
        $this->stdout(Yii::t('app', 'Failed or not synchronized: {count} words.', ['count' => $failCount]) . PHP_EOL,
            Console::FG_YELLOW);

        return self::EXIT_CODE_NORMAL;
    }
}
