<?php

namespace App\Libraries;

use App\Models\OrderEventModel;
use App\Models\OrderModel;

class WebhookService
{
    /**
     * @return array{ok: bool, code: int, message: string, changed: bool}
     */
    public function handle(array $payload, string $signature, string $source = 'webhook'): array
    {
        $actor = $source === 'webhook' ? 'Webhook' : 'Sistem';

        foreach (['order_id', 'transaction_status', 'status_code', 'gross_amount'] as $field) {
            if (! isset($payload[$field]) || $payload[$field] === '') {
                (new ActivityLogger())->log(
                    'keamanan',
                    'peringatan',
                    'webhook_invalid',
                    'Payload webhook tidak lengkap: ' . $field . '.',
                    [
                        'aktor'     => $actor,
                        'referensi' => (string) ($payload['order_id'] ?? ''),
                        'metadata'  => ['sumber' => $source, 'field' => $field],
                    ]
                );

                return ['ok' => false, 'code' => 400, 'message' => 'Payload tidak lengkap: ' . $field . '.', 'changed' => false];
            }
        }

        $order = model(OrderModel::class)->findByOrderId((string) $payload['order_id']);

        if ($order === null) {
            (new ActivityLogger())->log(
                'keamanan',
                'peringatan',
                'webhook_order_tidak_ditemukan',
                'Webhook diterima untuk nomor pesanan yang tidak dikenal.',
                [
                    'aktor'     => $actor,
                    'referensi' => (string) $payload['order_id'],
                    'metadata'  => ['sumber' => $source],
                ]
            );

            return ['ok' => false, 'code' => 404, 'message' => 'Pesanan tidak ditemukan.', 'changed' => false];
        }

        if (! $this->signatureIsValid($payload, $signature)) {
            model(OrderEventModel::class)->log(
                $order['order_id'],
                'webhook_invalid',
                'Signature webhook tidak valid. Notifikasi diabaikan.',
                ['status' => $payload['transaction_status']]
            );

            (new ActivityLogger())->log(
                'keamanan',
                'bahaya',
                'webhook_signature_invalid',
                'Signature webhook tidak valid untuk pesanan ' . $order['order_id'] . '.',
                [
                    'aktor'     => $actor,
                    'referensi' => $order['order_id'],
                    'metadata'  => ['sumber' => $source, 'status' => (string) $payload['transaction_status']],
                ]
            );

            return ['ok' => false, 'code' => 403, 'message' => 'Signature tidak valid.', 'changed' => false];
        }

        $grossAmount = (int) round((float) $payload['gross_amount']);

        if ($grossAmount !== (int) $order['nominal']) {
            model(OrderEventModel::class)->log(
                $order['order_id'],
                'webhook_invalid',
                'Nominal webhook tidak sesuai dengan nominal pesanan.',
                $payload
            );

            (new ActivityLogger())->log(
                'keamanan',
                'bahaya',
                'webhook_nominal_tidak_cocok',
                'Nominal webhook tidak sesuai dengan nominal pesanan ' . $order['order_id'] . '.',
                [
                    'aktor'     => $actor,
                    'referensi' => $order['order_id'],
                    'metadata'  => [
                        'sumber'     => $source,
                        'diterima'   => $grossAmount,
                        'seharusnya' => (int) $order['nominal'],
                    ],
                ]
            );

            return ['ok' => false, 'code' => 400, 'message' => 'Nominal tidak sesuai.', 'changed' => false];
        }

        $status = (string) $payload['transaction_status'];
        $fraud  = (string) ($payload['fraud_status'] ?? '');

        if ($source !== 'status_poll') {
            model(OrderEventModel::class)->log(
                $order['order_id'],
                'webhook',
                'Notifikasi gateway diterima: ' . $status . '.',
                $payload
            );
        }

        $fulfillment = new OrderFulfillment();

        if ($status === 'settlement' || ($status === 'capture' && in_array($fraud, ['', 'accept'], true))) {
            $changed = $fulfillment->markPaid($order, $payload, $source);

            return ['ok' => true, 'code' => 200, 'message' => 'Pembayaran diproses.', 'changed' => $changed];
        }

        if ($status === 'pending') {
            return ['ok' => true, 'code' => 200, 'message' => 'Pembayaran masih menunggu.', 'changed' => false];
        }

        if ($status === 'expire') {
            $changed = $fulfillment->markExpired($order, $payload, $source);

            return ['ok' => true, 'code' => 200, 'message' => 'Pesanan ditandai kedaluwarsa.', 'changed' => $changed];
        }

        if (in_array($status, ['deny', 'cancel', 'failure'], true)) {
            $changed = $fulfillment->markFailed($order, $payload, $source);

            return ['ok' => true, 'code' => 200, 'message' => 'Pembayaran gagal dicatat.', 'changed' => $changed];
        }

        return ['ok' => true, 'code' => 200, 'message' => 'Status tidak mengubah pesanan.', 'changed' => false];
    }

    private function signatureIsValid(array $payload, string $signature): bool
    {
        if ($signature === '') {
            return false;
        }

        $payment = config('Payment');

        if ($payment->effectiveDriver() === 'midtrans') {
            $expected = (new PaymentService())->midtransSignature($payload);
        } else {
            $expected = (new PaymentService())->signature($payload);
        }

        return hash_equals($expected, $signature);
    }
}
