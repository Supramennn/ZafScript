<?php

use App\Models\ActivityLogModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class ActivityLogPageTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    public function testAdminPageRendersAndFiltersLogs(): void
    {
        (new ActivityLogModel())->record([
            'kategori'   => 'keamanan',
            'tingkat'    => 'peringatan',
            'peristiwa'  => 'login_gagal',
            'pesan'      => 'Login gagal dari IP mencurigakan.',
            'aktor'      => 'admin@example.test',
            'ip_address' => '203.0.113.5',
        ]);

        (new ActivityLogModel())->record([
            'kategori'  => 'admin',
            'tingkat'   => 'info',
            'peristiwa' => 'produk_dibuat',
            'pesan'     => 'Produk baru ditambahkan.',
            'aktor'     => 'admin@example.test',
        ]);

        $result = $this->withSession($this->adminSession())
            ->get('admin/log-aktivitas');

        $result->assertOK();
        $result->assertSee('Log aktivitas');
        $result->assertSee('Login gagal dari IP mencurigakan.');
        $result->assertSee('Produk baru ditambahkan.');
        $result->assertSee('203.0.113.5');

        $filtered = $this->withSession($this->adminSession())
            ->get('admin/log-aktivitas?kategori=admin');

        $filtered->assertOK();
        $filtered->assertSee('Produk baru ditambahkan.');
        $filtered->assertDontSee('Login gagal dari IP mencurigakan.');
    }

    public function testDashboardShowsRecentSecurityPanel(): void
    {
        (new ActivityLogModel())->record([
            'kategori'  => 'keamanan',
            'tingkat'   => 'bahaya',
            'peristiwa' => 'webhook_signature_invalid',
            'pesan'     => 'Signature webhook tidak valid untuk pesanan INV-1.',
            'aktor'     => 'Webhook',
        ]);

        $result = $this->withSession($this->adminSession())->get('admin');

        $result->assertOK();
        $result->assertSee('Keamanan terbaru');
        $result->assertSee('Signature webhook tidak valid untuk pesanan INV-1.');
    }

    public function testGuestAccessIsRedirectedAndLogged(): void
    {
        $result = $this->get('admin/log-aktivitas');

        $result->assertStatus(302);

        $this->seeInDatabase('activity_logs', [
            'kategori'  => 'keamanan',
            'tingkat'   => 'peringatan',
            'peristiwa' => 'akses_admin_ditolak',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function adminSession(): array
    {
        return [
            'admin_id'    => 1,
            'admin_name'  => 'Admin',
            'admin_email' => 'admin@example.test',
        ];
    }
}
