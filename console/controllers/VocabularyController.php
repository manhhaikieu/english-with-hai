<?php

namespace console\controllers;

use backend\services\VocabularyRepairService;
use yii\console\Controller;
use yii\console\ExitCode;

class VocabularyController extends Controller
{
    /**
     * Audits and repairs invalid phonetics and untranslated definitions in one course.
     */
    public function actionRepairCourse($courseId, $batchSize = 10)
    {
        $report = (new VocabularyRepairService())->repairCourse($courseId, $batchSize);
        if (!$report->courseFound) {
            $this->stderr("Course not found.\n");
            return ExitCode::DATAERR;
        }
        if (!$report->invalidDataFound) {
            $this->stdout("No invalid vocabulary data found.\n");
            return ExitCode::OK;
        }

        $this->stdout("Repaired {$report->repaired} words; {$report->failed} words still need review.\n");
        if ($report->failedWords) {
            $this->stdout('Needs review: ' . implode(', ', $report->failedWords) . "\n");
        }
        return $report->isSuccessful() ? ExitCode::OK : ExitCode::UNSPECIFIED_ERROR;
    }
}
