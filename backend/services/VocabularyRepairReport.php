<?php

namespace backend\services;

class VocabularyRepairReport
{
    public $courseFound      = true;
    public $invalidDataFound = true;
    public $repaired         = 0;
    public $failed           = 0;
    public $failedWords      = [];

    /**
     * @return self
     */
    public static function courseNotFound()
    {
        $report                   = new self();
        $report->courseFound      = false;
        $report->invalidDataFound = false;
        return $report;
    }

    /**
     * @return self
     */
    public static function clean()
    {
        $report                   = new self();
        $report->invalidDataFound = false;
        return $report;
    }

    /**
     * @return bool
     */
    public function isSuccessful()
    {
        return $this->courseFound && $this->failed === 0;
    }
}
