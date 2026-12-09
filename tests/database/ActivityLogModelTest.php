<?php

use App\Models\ActivityLogModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * @internal
 */
final class ActivityLogModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    public function testMigrationCreatesReadyTable(): void
    {
        $this->assertTrue((new ActivityLogModel())->isReady());
    }

    public function testRecordNormalizesFieldsAndMetadata(): void
    {
        $model = new ActivityLogModel();

        $model->record([
            'kategori'   => 'kategori-aneh',
            'tingkat'    => 'bahaya',
            'peristiwa'  => 'login_gagal',
            'pesan'      => '  Percobaan masuk gagal.  ',
            'aktor'      => '   ',
            'metadata'   => ['percobaan' => 2],
            'created_at' => '2026-12-09 10:00:00',
        ]);

        $row = $model->orderBy('id', 'DESC')->first();

        $this->assertSame('sistem', $row['kategori']);
        $this->assertSame('bahaya', $row['tingkat']);
        $this->assertSame('Percobaan masuk gagal.', $row['pesan']);
        $this->assertNull($row['aktor']);
        $this->assertSame(['percobaan' => 2], json_decode((string) $row['metadata'], true));
    }

    public function testRecordDoesNotSilentlyIgnoreFailedInsert(): void
    {
        $model = new class extends ActivityLogModel {
            public function insert($row = null, bool $returnID = true)
            {
                return false;
            }
        };

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Activity log insert returned false.');

        $model->record(['peristiwa' => 'login_sukses']);
    }

    public function testFiltersSummaryAndPrune(): void
    {
        $now = date('Y-m-d H:i:s');
        $old = date('Y-m-d H:i:s', time() - 120 * 86400);

        (new ActivityLogModel())->record([
            'kategori'   => 'keamanan',
            'tingkat'    => 'bahaya',
            'peristiwa'  => 'login_gagal',
            'pesan'      => 'Login gagal dari IP mencurigakan.',
            'ip_address' => '203.0.113.5',
            'created_at' => $now,
        ]);

        (new ActivityLogModel())->record([
            'kategori'   => 'admin',
            'tingkat'    => 'info',
            'peristiwa'  => 'produk_dibuat',
            'pesan'      => 'Produk baru ditambahkan.',
            'aktor'      => 'admin@example.test',
            'created_at' => $now,
        ]);

        (new ActivityLogModel())->record([
            'kategori'   => 'sistem',
            'tingkat'    => 'info',
            'peristiwa'  => 'cron_expire',
            'pesan'      => 'Cron lama.',
            'created_at' => $old,
        ]);

        $summary = (new ActivityLogModel())->todaySummary();

        $this->assertSame(2, $summary['total']);
        $this->assertSame(1, $summary['bahaya']);
        $this->assertSame(1, $summary['keamanan']);

        $filtered = (new ActivityLogModel())
            ->applyFilters('203.0.113', 'keamanan', 'bahaya')
            ->findAll();

        $this->assertCount(1, $filtered);
        $this->assertSame('login_gagal', $filtered[0]['peristiwa']);

        $security = (new ActivityLogModel())->recentSecurity(5);

        $this->assertCount(1, $security);
        $this->assertSame('keamanan', $security[0]['kategori']);

        $this->assertSame(1, (new ActivityLogModel())->pruneOlderThan(90));
        $this->assertSame(2, (new ActivityLogModel())->countAllResults());
    }
}
