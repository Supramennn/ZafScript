<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class ActivityLog extends BaseConfig
{
    public int $retentionDays = 90;
    public int $perPage       = 30;

    public function __construct()
    {
        parent::__construct();

        $this->retentionDays = max(7, (int) env('ACTIVITY_LOG_RETENTION_DAYS', $this->retentionDays));
        $this->perPage       = max(10, min(100, (int) env('ACTIVITY_LOG_PER_PAGE', $this->perPage)));
    }
}
