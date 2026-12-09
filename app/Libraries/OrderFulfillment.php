<?php

namespace App\Libraries;

use App\Models\OrderEventModel;
use App\Models\OrderModel;

class OrderFulfillment
{
    public function markPaid(array $order, array $payload, string $source = 'webhook'): bool
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('orders')
            ->where('order_id', $order['order_id'])
            ->whereIn('status', ['pending', 'expired'])
            ->update([
                'status'     => 'paid',
                'paid_at'    => $now,
                'updated_at' => $now,
            ]);

        if ($db->affectedRows() === 0) {
            model(OrderEventModel::class)->log(
                $order['order_id'],
                'webhook_duplikat',
                'Notifikasi pembayaran diterima, tetapi pesanan sudah tidak berstatus pending.',
                $payload
            );

            return false;
        }

        $fresh = model(OrderModel::class)->findByOrderId($order['order_id']);

        if ($fresh === null) {
            return false;
        }

        model(OrderEventModel::class)->log(
            $order['order_id'],
            'pembayaran',
            'Pembayaran diterima dari ' . $source . '.',
            $payload
        );

        $isManual = $source === 'admin';

        (new ActivityLogger())->log(
            'pesanan',
            $isManual ? 'peringatan' : 'info',
            $isManual ? 'pesanan_ditandai_lunas' : 'pembayaran_diterima',
            $isManual
                ? 'Pesanan ' . $order['order_id'] . ' ditandai dibayar manual oleh admin.'
                : 'Pembayaran pesanan ' . $order['order_id'] . ' diterima dari ' . $this->sourceLabel($source) . '.',
            [
                'aktor'     => $isManual ? (string) ($payload['admin'] ?? 'Admin') : 'Sistem',
                'referensi' => $order['order_id'],
                'metadata'  => [
                    'sumber'  => $source,
                    'nominal' => (int) $order['nominal'],
                    'metode'  => $order['payment_method'],
                ],
            ]
        );

        (new OrderMailer())->sendAccess($fresh);

        return true;
    }

    public function markExpired(array $order, array $payload = [], string $source = 'webhook'): bool
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('orders')
            ->where('order_id', $order['order_id'])
            ->where('status', 'pending')
            ->update([
                'status'     => 'expired',
                'updated_at' => $now,
            ]);

        if ($db->affectedRows() === 0) {
            return false;
        }

        model(OrderEventModel::class)->log(
            $order['order_id'],
            'kedaluwarsa',
            'Pesanan kedaluwarsa sebelum pembayaran diterima.',
            $payload
        );

        if ($source !== 'cron') {
            (new ActivityLogger())->log(
                'pesanan',
                'info',
                'pesanan_kedaluwarsa',
                'Pesanan ' . $order['order_id'] . ' kedaluwarsa sebelum pembayaran diterima.',
                [
                    'aktor'     => 'Sistem',
                    'referensi' => $order['order_id'],
                    'metadata'  => ['sumber' => $source],
                ]
            );
        }

        return true;
    }

    public function markFailed(array $order, array $payload = [], string $source = 'webhook'): bool
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('orders')
            ->where('order_id', $order['order_id'])
            ->whereIn('status', ['pending'])
            ->update([
                'status'     => 'gagal',
                'updated_at' => $now,
            ]);

        if ($db->affectedRows() === 0) {
            return false;
        }

        model(OrderEventModel::class)->log(
            $order['order_id'],
            'pembayaran_gagal',
            'Pembayaran gagal atau dibatalkan oleh gateway.',
            $payload
        );

        (new ActivityLogger())->log(
            'pesanan',
            'peringatan',
            'pembayaran_gagal',
            'Pembayaran pesanan ' . $order['order_id'] . ' gagal atau dibatalkan gateway.',
            [
                'aktor'     => 'Sistem',
                'referensi' => $order['order_id'],
                'metadata'  => ['sumber' => $source],
            ]
        );

        return true;
    }

    private function sourceLabel(string $source): string
    {
        return match ($source) {
            'sandbox'      => 'simulasi sandbox',
            'rekonsiliasi' => 'rekonsiliasi',
            'status_poll'  => 'pemeriksaan status Midtrans',
            'admin'        => 'admin',
            default        => 'webhook',
        };
    }

    /**
     * @return array{ok: bool, skipped?: bool, error?: string, driver?: string}
     */
    public function resendAccessEmail(array $order): array
    {
        if ($order['status'] !== 'paid') {
            return ['ok' => false, 'error' => 'Email akses hanya bisa dikirim untuk pesanan yang sudah dibayar.'];
        }

        return (new OrderMailer())->sendAccess($order, true);
    }
}
