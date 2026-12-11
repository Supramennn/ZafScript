<?php

use Config\Store;

if (! function_exists('asset_url')) {
    /**
     * URL aset statis dengan versi mtime agar cache immutable tidak basi.
     */
    function asset_url(string $path): string
    {
        $path = ltrim($path, '/');
        $file = FCPATH . $path;
        $version = is_file($file) ? filemtime($file) : false;

        return base_url($path) . ($version !== false ? '?v=' . $version : '');
    }
}

if (! function_exists('product_image_url')) {
    function product_image_url(?string $image): string
    {
        $image = trim((string) $image);

        if ($image === '') {
            return '';
        }

        $parts = parse_url($image);

        if (is_array($parts) && strtolower((string) ($parts['host'] ?? '')) === 'drive.google.com') {
            $path   = (string) ($parts['path'] ?? '');
            $fileId = '';

            if (preg_match('~^/file/d/([A-Za-z0-9_-]+)(?:/|$)~', $path, $matches) === 1) {
                $fileId = $matches[1];
            } elseif (in_array($path, ['/uc', '/thumbnail', '/open'], true)) {
                parse_str((string) ($parts['query'] ?? ''), $query);
                $fileId = is_string($query['id'] ?? null) ? $query['id'] : '';
            }

            if ($fileId !== '' && preg_match('/^[A-Za-z0-9_-]+$/', $fileId) === 1) {
                return 'https://drive.google.com/thumbnail?id=' . rawurlencode($fileId) . '&sz=w1600';
            }
        }

        return preg_match('#^https?://#i', $image) === 1 ? $image : base_url($image);
    }
}

if (! function_exists('store')) {
    function store(): Store
    {
        return config('Store');
    }
}

if (! function_exists('store_name')) {
    function store_name(): string
    {
        $name = trim((string) config('Store')->name);

        return $name !== '' ? $name : 'Nama Usaha';
    }
}

if (! function_exists('store_has_name')) {
    function store_has_name(): bool
    {
        return trim((string) config('Store')->name) !== '';
    }
}

if (! function_exists('store_initials')) {
    function store_initials(): string
    {
        $name = trim((string) config('Store')->name);

        if ($name === '') {
            return 'NU';
        }

        $words = preg_split('/\s+/u', $name) ?: [];
        $words = array_values(array_filter($words, static fn (string $word): bool => $word !== ''));

        if (count($words) >= 2) {
            return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
        }

        return mb_strtoupper(mb_substr($name, 0, 2));
    }
}

if (! function_exists('rupiah')) {
    function rupiah(int|float|string|null $amount): string
    {
        return 'Rp ' . number_format((int) $amount, 0, ',', '.');
    }
}

if (! function_exists('tanggal_id')) {
    function tanggal_id(?string $datetime, bool $withTime = true): string
    {
        if ($datetime === null || $datetime === '') {
            return '-';
        }

        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        $ts = strtotime($datetime);

        if ($ts === false) {
            return '-';
        }

        $hasil = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);

        return $withTime ? $hasil . ', ' . date('H:i', $ts) : $hasil;
    }
}

if (! function_exists('status_pesanan_label')) {
    function status_pesanan_label(string $status): string
    {
        return match ($status) {
            'pending' => 'Menunggu bayar',
            'paid'    => 'Sudah dibayar',
            'expired' => 'Kedaluwarsa',
            'gagal'   => 'Gagal',
            default   => ucfirst($status),
        };
    }
}

if (! function_exists('status_pesanan_tone')) {
    function status_pesanan_tone(string $status): string
    {
        return match ($status) {
            'paid'    => 'ok',
            'pending' => 'warn',
            'expired' => 'muted',
            'gagal'   => 'danger',
            default   => 'muted',
        };
    }
}

if (! function_exists('status_email_label')) {
    function status_email_label(string $status): string
    {
        return match ($status) {
            'terkirim' => 'Terkirim',
            'gagal'    => 'Gagal',
            'belum'    => 'Belum dikirim',
            default    => ucfirst($status),
        };
    }
}

if (! function_exists('status_email_tone')) {
    function status_email_tone(string $status): string
    {
        return match ($status) {
            'terkirim' => 'ok',
            'gagal'    => 'danger',
            default    => 'muted',
        };
    }
}

if (! function_exists('mask_email')) {
    function mask_email(string $email): string
    {
        if (! str_contains($email, '@')) {
            return $email;
        }

        [$name, $domain] = explode('@', $email, 2);
        $visible = mb_substr($name, 0, 2);

        return $visible . str_repeat('*', max(2, mb_strlen($name) - 2)) . '@' . $domain;
    }
}

if (! function_exists('normalize_phone')) {
    function normalize_phone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return $digits;
    }
}

if (! function_exists('product_features')) {
    function product_features(?string $text): array
    {
        if ($text === null || trim($text) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];

        return array_values(array_filter(array_map('trim', $lines), static fn (string $line): bool => $line !== ''));
    }
}

if (! function_exists('product_promo_state')) {
    /**
     * @param array<string, mixed> $product
     *
     * @return 'none'|'terjadwal'|'berakhir'|'aktif'
     */
    function product_promo_state(array $product, ?int $now = null): string
    {
        $harga = (int) ($product['harga'] ?? 0);
        $promo = (int) ($product['harga_promo'] ?? 0);

        if ($harga <= 0 || $promo <= 0 || $promo >= $harga) {
            return 'none';
        }

        $now      = $now ?? time();
        $mulai    = trim((string) ($product['promo_mulai'] ?? ''));
        $berakhir = trim((string) ($product['promo_berakhir'] ?? ''));

        if ($mulai !== '') {
            $start = strtotime($mulai);

            if ($start !== false && $start > $now) {
                return 'terjadwal';
            }
        }

        if ($berakhir !== '') {
            $end = strtotime($berakhir);

            if ($end !== false && $end <= $now) {
                return 'berakhir';
            }
        }

        return 'aktif';
    }
}

if (! function_exists('product_promo_active')) {
    /**
     * @param array<string, mixed> $product
     */
    function product_promo_active(array $product): bool
    {
        return product_promo_state($product) === 'aktif';
    }
}

if (! function_exists('product_price')) {
    /**
     * Harga yang benar-benar ditagih, sudah memperhitungkan promo aktif.
     *
     * @param array<string, mixed> $product
     */
    function product_price(array $product): int
    {
        return product_promo_active($product)
            ? (int) $product['harga_promo']
            : (int) $product['harga'];
    }
}

if (! function_exists('product_discount_amount')) {
    /**
     * @param array<string, mixed> $product
     */
    function product_discount_amount(array $product): int
    {
        return max(0, (int) $product['harga'] - product_price($product));
    }
}

if (! function_exists('product_discount_percent')) {
    /**
     * @param array<string, mixed> $product
     */
    function product_discount_percent(array $product): int
    {
        $harga = (int) ($product['harga'] ?? 0);
        $hemat = product_discount_amount($product);

        if ($harga <= 0 || $hemat <= 0) {
            return 0;
        }

        return max(1, min(99, (int) round(($hemat / $harga) * 100)));
    }
}

if (! function_exists('complexity_tone')) {
    function complexity_tone(string $complexity): string
    {
        return match (strtolower($complexity)) {
            'kompleks' => 'danger',
            'menengah' => 'warn',
            default    => 'muted',
        };
    }
}

if (! function_exists('payment_method_label')) {
    function payment_method_label(?string $method): string
    {
        return match ($method) {
            'bsi_va'     => 'BSI',
            'cimb_va'    => 'CIMB Niaga',
            'bni_va'     => 'BNI',
            'bri_va'     => 'BRI',
            'gopay'      => 'GoPay',
            'echannel'   => 'Bank Mandiri',
            'permata_va' => 'PermataBank',
            'qris'       => 'QRIS',
            default      => 'Belum dipilih',
        };
    }
}

if (! function_exists('payment_reference_label')) {
    function payment_reference_label(?string $method): string
    {
        return match ($method) {
            'bsi_va', 'cimb_va', 'bni_va', 'bri_va', 'permata_va' => 'Nomor virtual account',
            'echannel' => 'Kode pembayaran Bank Mandiri',
            'gopay'    => 'Kode pembayaran GoPay',
            'qris'     => 'Kode simulasi QRIS',
            default    => 'Referensi pembayaran',
        };
    }
}

if (! function_exists('activity_kategori_label')) {
    function activity_kategori_label(string $kategori): string
    {
        return match ($kategori) {
            'keamanan' => 'Keamanan',
            'admin'    => 'Admin',
            'pesanan'  => 'Pesanan',
            'sistem'   => 'Sistem',
            default    => ucfirst($kategori),
        };
    }
}

if (! function_exists('activity_kategori_tone')) {
    function activity_kategori_tone(string $kategori): string
    {
        return match ($kategori) {
            'keamanan' => 'warn',
            'pesanan'  => 'ok',
            default    => 'muted',
        };
    }
}

if (! function_exists('activity_tingkat_label')) {
    function activity_tingkat_label(string $tingkat): string
    {
        return match ($tingkat) {
            'peringatan' => 'Peringatan',
            'bahaya'     => 'Bahaya',
            default      => 'Info',
        };
    }
}

if (! function_exists('activity_tingkat_tone')) {
    function activity_tingkat_tone(string $tingkat): string
    {
        return match ($tingkat) {
            'peringatan' => 'warn',
            'bahaya'     => 'danger',
            default      => 'muted',
        };
    }
}

if (! function_exists('activity_peristiwa_label')) {
    function activity_peristiwa_label(string $peristiwa): string
    {
        return match ($peristiwa) {
            'login_sukses'                     => 'Login berhasil',
            'login_gagal'                      => 'Login gagal',
            'login_dikunci'                    => 'Akun dikunci',
            'login_terkunci'                   => 'Login saat terkunci',
            'logout'                           => 'Logout',
            'akses_admin_ditolak'              => 'Akses admin ditolak',
            'rate_limit'                       => 'Batas percobaan',
            'webhook_invalid'                  => 'Webhook tidak valid',
            'webhook_order_tidak_ditemukan'    => 'Webhook pesanan tidak dikenal',
            'webhook_signature_invalid'        => 'Signature webhook salah',
            'webhook_nominal_tidak_cocok'      => 'Nominal webhook salah',
            'cron_ditolak'                     => 'Token cron ditolak',
            'cron_secret_kosong'               => 'CRON_SECRET kosong',
            'cron_retry_email'                 => 'Cron retry email',
            'cron_rekonsiliasi'                => 'Cron rekonsiliasi',
            'cron_expire'                      => 'Cron kedaluwarsa',
            'checkout_bot'                     => 'Checkout bot',
            'checkout_gagal'                   => 'Checkout gagal',
            'pembayaran_token_invalid'         => 'Token pembayaran salah',
            'pembayaran_metode_invalid'        => 'Metode pembayaran salah',
            'pembayaran_gagal_dibuat'          => 'Transaksi gagal dibuat',
            'pembayaran_simulasi'              => 'Simulasi pembayaran',
            'pembayaran_diterima'              => 'Pembayaran diterima',
            'pesanan_ditandai_lunas'           => 'Ditandai lunas manual',
            'pembayaran_gagal'                 => 'Pembayaran gagal',
            'pesanan_kedaluwarsa'              => 'Pesanan kedaluwarsa',
            'status_gagal'                     => 'Cek status gagal',
            'invoice_token_invalid'            => 'Token invoice salah',
            'pesanan_dibuat'                   => 'Pesanan dibuat',
            'pesanan_ekspor'                   => 'Ekspor pesanan',
            'pesanan_uji'                      => 'Pesanan uji',
            'email_akses_dikirim_ulang'        => 'Email akses dikirim ulang',
            'email_akses_gagal_dikirim_ulang'  => 'Email akses gagal dikirim',
            'email_gagal_dikirim_ulang'        => 'Kirim ulang email gagal',
            'email_pratinjau'                  => 'Pratinjau email',
            'email_uji'                        => 'Email uji',
            'email_uji_gagal'                  => 'Email uji gagal',
            'produk_dibuat'                    => 'Produk dibuat',
            'produk_diubah'                    => 'Produk diubah',
            'produk_status_diubah'             => 'Status produk diubah',
            'produk_dihapus'                   => 'Produk dihapus',
            'log_dibersihkan'                  => 'Log dibersihkan',
            default                            => ucwords(str_replace('_', ' ', $peristiwa)),
        };
    }
}
