<?php

namespace console\controllers;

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
            ->where(['or', 
                ['phonetic' => null], 
                ['phonetic' => ''],
                ['audio' => null],
                ['audio' => '']
            ])
            ->all();

        $total = count($words);
        if ($total === 0) {
            $this->stdout("Tất cả từ vựng trong cơ sở dữ liệu đã đầy đủ phiên âm và phát âm!\n", Console::FG_GREEN);
            return self::EXIT_CODE_NORMAL;
        }

        $this->stdout("Bắt đầu đồng bộ hóa cho {$total} từ vựng từ Dictionary API...\n", Console::FG_CYAN);
        
        $successCount = 0;
        $failCount = 0;

        foreach ($words as $index => $wordModel) {
            $word = trim($wordModel->word);
            $num = $index + 1;
            $this->stdout("[{$num}/{$total}] Đang xử lý từ: {$word}... ");

            // Query Free Dictionary API
            $apiUrl = "https://api.dictionaryapi.dev/api/v2/entries/en/" . rawurlencode(strtolower($word));
            
            $retryCount = 0;
            $maxRetries = 3;
            $isDone = false;
            $response = null;
            $httpCode = 0;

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
                    $this->stdout("[Rate Limit 429] Thử lại sau 4 giây (lần {$retryCount}/{$maxRetries})...\n", Console::FG_YELLOW);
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
                        $this->stdout("Thành công! [PhI: " . ($phonetic ? "/$phonetic/" : "N/A") . ", Audio: " . ($audio ? "Có" : "Không") . "]\n", Console::FG_GREEN);
                        $successCount++;
                    } else {
                        $this->stdout("Lỗi lưu DB: " . json_encode($wordModel->errors) . "\n", Console::FG_RED);
                        $failCount++;
                    }
                } else {
                    $this->stdout("Không tìm thấy cấu trúc dữ liệu phù hợp.\n", Console::FG_YELLOW);
                    $failCount++;
                }
            } elseif ($httpCode === 404) {
                $this->stdout("Không tìm thấy từ này trên Từ điển API.\n", Console::FG_YELLOW);
                $failCount++;
            } else {
                $this->stdout("Lỗi kết nối API (HTTP {$httpCode}).\n", Console::FG_RED);
                $failCount++;
            }

            // Respect API rate limits, dynamic spacing
            usleep(350000); // 0.35s sleep to be safer against rate-limiting

        }

        $this->stdout("\n-----------------------------------------\n", Console::FG_CYAN);
        $this->stdout("Hoàn tất quá trình đồng bộ!\n", Console::FG_CYAN);
        $this->stdout("Thành công: {$successCount} từ.\n", Console::FG_GREEN);
        $this->stdout("Thất bại/Không đồng bộ được: {$failCount} từ.\n", Console::FG_YELLOW);

        return self::EXIT_CODE_NORMAL;
    }
}
