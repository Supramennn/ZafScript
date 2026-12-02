<?php

use App\Libraries\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PaymentMethodsTest extends CIUnitTestCase
{
    public function testEveryPaymentMethodHasAMatchingMidtransChannel(): void
    {
        $this->assertSame(PaymentService::METHODS, array_keys(PaymentService::MIDTRANS_CHANNELS));
        $this->assertSame([
            'bsi_va'     => ['bsi_va'],
            'cimb_va'    => ['cimb_va'],
            'bni_va'     => ['bni_va'],
            'bri_va'     => ['bri_va'],
            'gopay'      => ['gopay'],
            'echannel'   => ['echannel'],
            'permata_va' => ['permata_va'],
            'qris'       => ['other_qris'],
        ], PaymentService::MIDTRANS_CHANNELS);
    }

    public function testBankMethodsAreMarkedAsVirtualAccountsForSandbox(): void
    {
        $this->assertSame([
            'bsi_va',
            'cimb_va',
            'bni_va',
            'bri_va',
            'permata_va',
        ], PaymentService::VA_METHODS);
        $this->assertContains('echannel', PaymentService::BANK_METHODS);
    }

    public function testPaymentReferencesUseTheMatchingLabel(): void
    {
        foreach (PaymentService::VA_METHODS as $method) {
            $this->assertSame('Nomor virtual account', payment_reference_label($method));
        }

        $this->assertSame('Kode pembayaran Bank Mandiri', payment_reference_label('echannel'));
        $this->assertSame('Kode pembayaran GoPay', payment_reference_label('gopay'));
        $this->assertSame('Kode simulasi QRIS', payment_reference_label('qris'));
    }

    public function testPaymentPageRendersEveryConfiguredMethod(): void
    {
        $html = view('payment/show', [
            'driver'       => 'sandbox',
            'instructions' => [],
            'methods'      => PaymentService::METHODS,
            'showMethods'  => true,
            'order'        => [
                'order_id'        => 'INV-TEST',
                'access_token'    => str_repeat('a', 32),
                'payment_method'  => null,
                'payment_reference' => null,
                'expires_at'      => '2026-12-03 12:00:00',
                'nomor_invoice'   => 'INV/TEST',
                'product_nama'    => 'Produk uji',
                'email'           => 'buyer@example.test',
                'nominal'         => 10000,
            ],
        ]);

        foreach (PaymentService::METHODS as $method) {
            $this->assertStringContainsString('value="' . $method . '"', $html);
            $this->assertStringContainsString(payment_method_label($method), $html);
        }
    }

    public function testMidtransSnapTokenIsNotRenderedAsPaymentReference(): void
    {
        $snapToken = 'snap-token-test';
        $html = view('payment/show', [
            'driver'       => 'midtrans',
            'instructions' => [],
            'methods'      => PaymentService::METHODS,
            'showMethods'  => false,
            'order'        => [
                'order_id'        => 'INV-TEST',
                'access_token'    => str_repeat('a', 32),
                'payment_method'  => 'bsi_va',
                'payment_reference' => $snapToken,
                'payment_url'     => 'https://example.test/snap',
                'expires_at'      => '2026-12-03 12:00:00',
                'nomor_invoice'   => 'INV/TEST',
                'product_nama'    => 'Produk uji',
                'email'           => 'buyer@example.test',
                'nominal'         => 10000,
            ],
        ]);

        $this->assertStringNotContainsString($snapToken, $html);
        $this->assertStringContainsString('Buka halaman pembayaran Midtrans', $html);
    }
}
