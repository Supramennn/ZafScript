<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;

class ActivityLogs extends BaseController
{
    public function index(): string
    {
        $model    = model(ActivityLogModel::class);
        $ready    = $model->isReady();
        $config   = config('ActivityLog');
        $q        = trim((string) $this->request->getGet('q'));
        $kategori = (string) $this->request->getGet('kategori');
        $tingkat  = (string) $this->request->getGet('tingkat');
        $dari     = $this->validDate($this->request->getGet('dari'));
        $sampai   = $this->validDate($this->request->getGet('sampai'));

        if (! in_array($kategori, ActivityLogModel::KATEGORI, true)) {
            $kategori = '';
        }

        if (! in_array($tingkat, ActivityLogModel::TINGKAT, true)) {
            $tingkat = '';
        }

        $logs    = [];
        $pager   = null;
        $summary = ['total' => 0, 'peringatan' => 0, 'bahaya' => 0, 'keamanan' => 0];

        if ($ready) {
            $logs = $model->applyFilters($q, $kategori, $tingkat, $dari, $sampai)
                ->paginate($config->perPage, 'activity');
            $pager   = $model->pager;
            $summary = $model->todaySummary();
        }

        return $this->renderAdmin('admin/activity/index', [
            'ready'         => $ready,
            'logs'          => $logs,
            'pager'         => $pager,
            'q'             => $q,
            'kategori'      => $kategori,
            'tingkat'       => $tingkat,
            'dari'          => $dari,
            'sampai'        => $sampai,
            'summary'       => $summary,
            'retentionDays' => $config->retentionDays,
        ], [
            'title'  => 'Log aktivitas',
            'active' => 'activity',
        ]);
    }

    public function prune()
    {
        $model = model(ActivityLogModel::class);

        if (! $model->isReady()) {
            return redirect()->to('admin/log-aktivitas')->with('error', 'Tabel log aktivitas belum tersedia. Jalankan migrasi terlebih dahulu.');
        }

        $days    = config('ActivityLog')->retentionDays;
        $deleted = $model->pruneOlderThan($days);

        $this->logActivity('sistem', 'info', 'log_dibersihkan', 'Log aktivitas lama dibersihkan.', [
            'metadata' => ['hari' => $days, 'dihapus' => $deleted],
        ]);

        return redirect()->to('admin/log-aktivitas')
            ->with('success', $deleted . ' log lebih lama dari ' . $days . ' hari dihapus.');
    }

    private function validDate(mixed $value): string
    {
        $value = trim((string) $value);

        if ($value === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return '';
        }

        $date = date_create_from_format('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
    }
}
