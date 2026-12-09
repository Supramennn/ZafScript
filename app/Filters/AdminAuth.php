<?php

namespace App\Filters;

use App\Libraries\ActivityLogger;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('admin_id') === null) {
            (new ActivityLogger())->log(
                'keamanan',
                'peringatan',
                'akses_admin_ditolak',
                'Akses dashboard ditolak karena belum masuk.',
                ['aktor' => 'Pengunjung']
            );

            return redirect()->to('admin/login')->with('error', 'Silakan masuk untuk membuka dashboard.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
