<?php

namespace console\controllers;

use common\models\SkillActivity;
use common\models\SpeechAudioCache;
use common\models\SpeechAudioUsage;
use RuntimeException;
use Yii;
use yii\console\Controller;
use yii\helpers\Console;
use yii\helpers\FileHelper;

/**
 * Maintains private persistent listening audio without deleting live content.
 */
class ListeningAudioController extends Controller
{
    /** @var int Only report changes unless explicitly set to 0. */
    public $dryRun = 1;

    /** @var int Grace period for unreferenced cache entries. */
    public $graceDays = 30;

    /**
     * {@inheritdoc}
     */
    public function options($actionID)
    {
        return array_merge(parent::options($actionID), ['dryRun', 'graceDays']);
    }

    /**
     * {@inheritdoc}
     */
    public function optionAliases()
    {
        return array_merge(parent::optionAliases(), [
            'd' => 'dryRun',
            'g' => 'graceDays',
        ]);
    }

    /**
     * Removes temporary, broken, and genuinely unreferenced audio only.
     *
     * php yii listening-audio/cleanup
     * php yii listening-audio/cleanup --dry-run=0 --grace-days=30
     *
     * @return int
     */
    public function actionCleanup()
    {
        $dryRun = $this->normalizeDryRun();
        $graceDays = max(1, (int)$this->graceDays);
        $cutoff = time() - ($graceDays * 86400);
        $storagePath = $this->getStoragePath();
        FileHelper::createDirectory($storagePath, 0775, true);

        $summary = [
            'stale_usages'       => 0,
            'missing_file_rows'  => 0,
            'unreferenced_audio' => 0,
            'orphan_files'       => 0,
            'temporary_files'    => 0,
            'reclaimed_bytes'    => 0,
            'errors'             => 0,
        ];

        $staleUsageIds = SpeechAudioUsage::find()
            ->alias('usage')
            ->innerJoin(['activity' => SkillActivity::tableName()], '[[activity]].[[id]] = [[usage]].[[activity_id]]')
            ->where(['<>', 'activity.status', SkillActivity::STATUS_ACTIVE])
            ->select('usage.id')
            ->column();
        $summary['stale_usages'] = count($staleUsageIds);
        if (!$dryRun && $staleUsageIds) {
            SpeechAudioUsage::deleteAll(['id' => $staleUsageIds]);
        }

        $knownFiles = [];
        foreach (SpeechAudioCache::find()->each(100) as $audio) {
            /** @var SpeechAudioCache $audio */
            $fileName = $this->validateFileName((string)$audio->file_path);
            if ($fileName === null) {
                $summary['missing_file_rows']++;
                if (!$dryRun) {
                    $audio->delete();
                }
                continue;
            }

            $knownFiles[$fileName] = true;
            $path = $storagePath . DIRECTORY_SEPARATOR . $fileName;
            if (!is_file($path) || !is_readable($path) || filesize($path) !== (int)$audio->file_size) {
                $summary['missing_file_rows']++;
                if (!$dryRun) {
                    if (is_file($path)) {
                        $summary['reclaimed_bytes'] += (int)filesize($path);
                        if (!@unlink($path)) {
                            $summary['errors']++;
                            continue;
                        }
                    }
                    $audio->delete();
                }
            }
        }

        $unreferenced = SpeechAudioCache::find()
            ->alias('audio')
            ->leftJoin(['usage' => SpeechAudioUsage::tableName()], '[[usage]].[[audio_id]] = [[audio]].[[id]]')
            ->where(['usage.id' => null])
            ->andWhere(['<', 'audio.last_accessed_at', $cutoff])
            ->all();
        foreach ($unreferenced as $audio) {
            /** @var SpeechAudioCache $audio */
            $fileName = $this->validateFileName((string)$audio->file_path);
            $path = $fileName === null ? null : $storagePath . DIRECTORY_SEPARATOR . $fileName;
            $summary['unreferenced_audio']++;
            if (!$dryRun) {
                if ($path !== null && is_file($path)) {
                    $size = (int)filesize($path);
                    if (!@unlink($path)) {
                        $summary['errors']++;
                        continue;
                    }
                    $summary['reclaimed_bytes'] += $size;
                }
                $audio->delete();
            }
        }

        foreach (scandir($storagePath) ?: [] as $fileName) {
            if ($fileName === '.' || $fileName === '..' || $fileName === '.gitignore') {
                continue;
            }
            $path = $storagePath . DIRECTORY_SEPARATOR . $fileName;
            if (!is_file($path)) {
                continue;
            }
            $modifiedAt = (int)filemtime($path);
            $isTemporary = substr($fileName, -5) === '.lock' || strpos($fileName, 'speech-') === 0;
            if ($isTemporary && $modifiedAt < time() - 86400) {
                $summary['temporary_files']++;
                if (!$dryRun) {
                    $this->deleteFile($path, $summary);
                }
                continue;
            }
            if ($this->validateFileName($fileName) !== null
                && !isset($knownFiles[$fileName])
                && $modifiedAt < $cutoff
            ) {
                $summary['orphan_files']++;
                if (!$dryRun) {
                    $this->deleteFile($path, $summary);
                }
            }
        }

        $this->printSummary($storagePath, $dryRun, $graceDays, $summary);

        return $summary['errors'] === 0 ? self::EXIT_CODE_NORMAL : self::EXIT_CODE_ERROR;
    }

    /**
     * Moves files created under frontend/runtime to persistent storage.
     *
     * @return int
     */
    public function actionMigrateLegacy()
    {
        $dryRun = $this->normalizeDryRun();
        $storagePath = $this->getStoragePath();
        $legacyPath = Yii::getAlias($this->getConfigValue(
            'legacyStoragePath',
            '@frontend/runtime/listening-audio'
        ));
        FileHelper::createDirectory($storagePath, 0775, true);

        $moved = 0;
        $skipped = 0;
        $errors = 0;
        foreach (SpeechAudioCache::find()->each(100) as $audio) {
            /** @var SpeechAudioCache $audio */
            $fileName = $this->validateFileName((string)$audio->file_path);
            if ($fileName === null) {
                $errors++;
                continue;
            }
            $source = $legacyPath . DIRECTORY_SEPARATOR . $fileName;
            $destination = $storagePath . DIRECTORY_SEPARATOR . $fileName;
            if (is_file($destination) || !is_file($source)) {
                $skipped++;
                continue;
            }
            $moved++;
            if (!$dryRun && !$this->moveFile($source, $destination)) {
                $errors++;
            }
        }

        $this->stdout(($dryRun ? '[DRY RUN] ' : '') . 'Legacy listening audio migration' . PHP_EOL, Console::FG_CYAN);
        $this->stdout('From: ' . $legacyPath . PHP_EOL);
        $this->stdout('To:   ' . $storagePath . PHP_EOL);
        $this->stdout("Moved: {$moved}; skipped: {$skipped}; errors: {$errors}" . PHP_EOL);

        return $errors === 0 ? self::EXIT_CODE_NORMAL : self::EXIT_CODE_ERROR;
    }

    /**
     * @return bool
     */
    private function normalizeDryRun()
    {
        return !in_array((string)$this->dryRun, ['0', 'false', 'no'], true);
    }

    /**
     * @return string
     */
    private function getStoragePath()
    {
        $path = FileHelper::normalizePath(Yii::getAlias($this->getConfigValue(
            'storagePath',
            '@storage/private/listening-audio'
        )));
        if ($path === '' || $path === DIRECTORY_SEPARATOR || dirname($path) === $path) {
            throw new RuntimeException('Unsafe listening audio storage path.');
        }

        return $path;
    }

    /**
     * @param string $key
     * @param mixed $defaultValue
     * @return mixed
     */
    private function getConfigValue($key, $defaultValue)
    {
        $config = Yii::$app->params['listeningAudio'] ?? [];

        return isset($config[$key]) && $config[$key] !== '' ? $config[$key] : $defaultValue;
    }

    /**
     * @param string $fileName
     * @return string|null
     */
    private function validateFileName($fileName)
    {
        return preg_match('/^[a-f0-9]{64}\.(wav|mp3|ogg)$/', $fileName) ? $fileName : null;
    }

    /**
     * @param string $path
     * @param array $summary
     * @return void
     */
    private function deleteFile($path, array &$summary)
    {
        $size = (int)filesize($path);
        if (@unlink($path)) {
            $summary['reclaimed_bytes'] += $size;
        } else {
            $summary['errors']++;
        }
    }

    /**
     * @param string $source
     * @param string $destination
     * @return bool
     */
    private function moveFile($source, $destination)
    {
        if (@rename($source, $destination)) {
            return true;
        }
        if (!@copy($source, $destination)) {
            return false;
        }

        return @unlink($source);
    }

    /**
     * @param string $storagePath
     * @param bool $dryRun
     * @param int $graceDays
     * @param array $summary
     * @return void
     */
    private function printSummary($storagePath, $dryRun, $graceDays, array $summary)
    {
        $this->stdout(($dryRun ? '[DRY RUN] ' : '') . 'Listening audio cleanup' . PHP_EOL, Console::FG_CYAN);
        $this->stdout('Storage: ' . $storagePath . PHP_EOL);
        $this->stdout('Grace period: ' . $graceDays . ' days' . PHP_EOL);
        foreach ($summary as $name => $value) {
            $this->stdout(str_replace('_', ' ', ucfirst($name)) . ': ' . $value . PHP_EOL);
        }
    }
}
