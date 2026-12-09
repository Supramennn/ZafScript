<?php

namespace App\Libraries;

use App\Models\ActivityLogModel;
use CodeIgniter\HTTP\IncomingRequest;
use Throwable;

class ActivityLogger
{
    /**
     * Menyimpan satu baris log aktivitas tanpa menghentikan alur aplikasi.
     *
     * @param array{
     *     aktor?: string|null,
     *     referensi?: string|null,
     *     metadata?: array<string, mixed>|string|null,
     *     ip_address?: string|null,
     *     user_agent?: string|null
     * } $context
     */
    public function log(string $kategori, string $tingkat, string $peristiwa, string $pesan, array $context = []): void
    {
        try {
            $data = [
                'kategori'   => $kategori,
                'tingkat'    => $tingkat,
                'peristiwa'  => $peristiwa,
                'pesan'      => $pesan,
                'aktor'      => $context['aktor'] ?? null,
                'referensi'  => $context['referensi'] ?? null,
                'metadata'   => $context['metadata'] ?? null,
            ];

            if (is_cli()) {
                $data['metode'] = 'CLI';
            } else {
                $request = service('request');

                if ($request instanceof IncomingRequest) {
                    $data['ip_address'] = $context['ip_address'] ?? $this->clientIp($request);
                    $data['user_agent'] = $context['user_agent'] ?? $request->getUserAgent()->getAgentString();
                    $data['metode']     = $request->getMethod();
                    $data['path']       = $request->getPath();
                }
            }

            model(ActivityLogModel::class)->record($data);
        } catch (Throwable $e) {
            log_message('error', 'Log aktivitas gagal disimpan: {message}', ['message' => $e->getMessage()]);
        }
    }

    /**
     * Vercel menimpa X-Forwarded-For dengan IP publik pengunjung.
     */
    private function clientIp(IncomingRequest $request): string
    {
        foreach (['X-Forwarded-For', 'X-Real-IP'] as $header) {
            $value = trim($request->getHeaderLine($header));

            if ($value === '') {
                continue;
            }

            $candidate = trim(explode(',', $value)[0]);

            if (filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
                return $candidate;
            }
        }

        return $request->getIPAddress();
    }
}
