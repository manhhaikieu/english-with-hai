<?php

namespace backend\dto;

/**
 * Read-only view data for the administration dashboard.
 */
class AdminDashboardData
{
    /** @var array[] */
    public $kpis;

    /** @var array */
    public $charts;

    /** @var array[] */
    public $activityBreakdown;

    /** @var array[] */
    public $completionBreakdown;

    /** @var array[] */
    public $recentAttempts;

    /** @var array[] */
    public $recentContent;

    /** @var array */
    public $aiStatus;

    /** @var array[] */
    public $alerts;

    /** @var array */
    public $contentSummary;

    public function __construct(
        array $kpis,
        array $charts,
        array $activityBreakdown,
        array $completionBreakdown,
        array $recentAttempts,
        array $recentContent,
        array $aiStatus,
        array $alerts = [],
        array $contentSummary = []
    ) {
        $this->kpis                = $kpis;
        $this->charts              = $charts;
        $this->activityBreakdown   = $activityBreakdown;
        $this->completionBreakdown = $completionBreakdown;
        $this->recentAttempts      = $recentAttempts;
        $this->recentContent       = $recentContent;
        $this->aiStatus            = $aiStatus;
        $this->alerts              = $alerts;
        $this->contentSummary      = $contentSummary;
    }
}
