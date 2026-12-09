<?php

namespace App\Commands;

use App\Libraries\ActivityLogger;
use App\Models\ActivityLogModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class PruneActivityLogs extends BaseCommand
{
    protected $group       = 'Nexus Diji';
    protected $name        = 'activity:prune';
    protected $description = 'Menghapus log aktivitas yang lebih lama dari batas retensi.';
    protected $usage       = 'activity:prune [hari]';
    protected $arguments   = [
        'hari' => 'Jumlah hari retensi. Default dari ACTIVITY_LOG_RETENTION_DAYS atau 90.',
    ];

    public function run(array $params)
    {
        $model = model(ActivityLogModel::class);

        if (! $model->isReady()) {
            CLI::error('Tabel activity_logs belum ada. Jalankan php spark migrate terlebih dahulu.');

            return 1;
        }

        $days    = isset($params[0]) ? max(1, (int) $params[0]) : config('ActivityLog')->retentionDays;
        $deleted = $model->pruneOlderThan($days);

        (new ActivityLogger())->log('sistem', 'info', 'log_dibersihkan', 'Log aktivitas lama dibersihkan lewat CLI.', [
            'aktor'    => 'CLI',
            'metadata' => ['hari' => $days, 'dihapus' => $deleted],
        ]);

        CLI::write($deleted . ' log lebih lama dari ' . $days . ' hari dihapus.', 'green');

        return 0;
    }
}
