<?php

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

class ActivityLogModel extends Model
{
    public const KATEGORI = ['keamanan', 'admin', 'pesanan', 'sistem'];
    public const TINGKAT  = ['info', 'peringatan', 'bahaya'];

    protected $table         = 'activity_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'kategori', 'tingkat', 'peristiwa', 'pesan', 'aktor',
        'ip_address', 'user_agent', 'metode', 'path', 'referensi', 'metadata', 'created_at',
    ];
    protected $useTimestamps = false;

    public function isReady(): bool
    {
        try {
            return $this->db->tableExists($this->table);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public function record(array $data): void
    {
        $result = $this->insert([
            'kategori'   => $this->enumValue((string) ($data['kategori'] ?? 'sistem'), self::KATEGORI, 'sistem'),
            'tingkat'    => $this->enumValue((string) ($data['tingkat'] ?? 'info'), self::TINGKAT, 'info'),
            'peristiwa'  => $this->cut((string) ($data['peristiwa'] ?? 'lainnya'), 60),
            'pesan'      => $this->cut((string) ($data['pesan'] ?? ''), 255),
            'aktor'      => $this->nullableCut($data['aktor'] ?? null, 190),
            'ip_address' => $this->nullableCut($data['ip_address'] ?? null, 45),
            'user_agent' => $this->nullableCut($data['user_agent'] ?? null, 255),
            'metode'     => $this->nullableCut($data['metode'] ?? null, 10),
            'path'       => $this->nullableCut($data['path'] ?? null, 255),
            'referensi'  => $this->nullableCut($data['referensi'] ?? null, 120),
            'metadata'   => $this->metadata($data['metadata'] ?? null),
            'created_at' => (string) ($data['created_at'] ?? date('Y-m-d H:i:s')),
        ]);

        if ($result === false) {
            throw new \RuntimeException('Activity log insert returned false.');
        }
    }

    public function applyFilters(
        string $q = '',
        string $kategori = '',
        string $tingkat = '',
        string $dari = '',
        string $sampai = ''
    ): self {
        if ($q !== '') {
            $this->groupStart()
                ->like('pesan', $q)
                ->orLike('aktor', $q)
                ->orLike('ip_address', $q)
                ->orLike('path', $q)
                ->orLike('peristiwa', $q)
                ->orLike('referensi', $q)
                ->groupEnd();
        }

        if ($kategori !== '' && in_array($kategori, self::KATEGORI, true)) {
            $this->where('kategori', $kategori);
        }

        if ($tingkat !== '' && in_array($tingkat, self::TINGKAT, true)) {
            $this->where('tingkat', $tingkat);
        }

        if ($dari !== '') {
            $this->where('created_at >=', $dari . ' 00:00:00');
        }

        if ($sampai !== '') {
            $this->where('created_at <=', $sampai . ' 23:59:59');
        }

        return $this->orderBy('id', 'DESC');
    }

    /**
     * @return array{total: int, peringatan: int, bahaya: int, keamanan: int}
     */
    public function todaySummary(): array
    {
        $row = $this->db->table($this->table)
            ->select('COUNT(*) AS total', false)
            ->select("SUM(CASE WHEN tingkat = 'peringatan' THEN 1 ELSE 0 END) AS peringatan", false)
            ->select("SUM(CASE WHEN tingkat = 'bahaya' THEN 1 ELSE 0 END) AS bahaya", false)
            ->select("SUM(CASE WHEN kategori = 'keamanan' THEN 1 ELSE 0 END) AS keamanan", false)
            ->where('created_at >=', date('Y-m-d 00:00:00'))
            ->get()
            ->getRowArray();

        return [
            'total'      => (int) ($row['total'] ?? 0),
            'peringatan' => (int) ($row['peringatan'] ?? 0),
            'bahaya'     => (int) ($row['bahaya'] ?? 0),
            'keamanan'   => (int) ($row['keamanan'] ?? 0),
        ];
    }

    public function recentSecurity(int $limit = 5): array
    {
        return $this->where('kategori', 'keamanan')
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    public function pruneOlderThan(int $days): int
    {
        $days   = max(1, $days);
        $cutoff = date('Y-m-d H:i:s', time() - ($days * 86400));

        $this->where('created_at <', $cutoff)->delete();

        return $this->db->affectedRows();
    }

    /**
     * @param list<string> $allowed
     */
    private function enumValue(string $value, array $allowed, string $fallback): string
    {
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function cut(string $value, int $length): string
    {
        return mb_substr(trim($value), 0, $length);
    }

    private function nullableCut(mixed $value, int $length): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $length);
    }

    private function metadata(mixed $metadata): ?string
    {
        if ($metadata === null || $metadata === '') {
            return null;
        }

        if (! is_string($metadata)) {
            $encoded  = json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $metadata = $encoded === false ? null : $encoded;
        }

        if ($metadata === null || $metadata === '') {
            return null;
        }

        if (strlen($metadata) > 8000) {
            return json_encode(
                ['ringkasan' => 'Metadata terlalu besar untuk disimpan.'],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }

        return $metadata;
    }
}
