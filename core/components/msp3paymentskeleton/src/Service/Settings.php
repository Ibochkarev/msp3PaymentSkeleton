<?php

declare(strict_types=1);

namespace Msp3PaymentSkeleton\Service;

use MiniShop3\Model\msPayment;
use MODX\Revolution\modX;
use Msp3PaymentSkeleton\Api\ApiClient;

/**
 * PROVIDER: add keys the merchant API needs. Prefer msPayment.properties over system settings.
 */
final class Settings
{
    public function __construct(
        private readonly modX $modx,
        private readonly ?msPayment $method = null,
    ) {
    }

    public function withMethod(?msPayment $method): self
    {
        return new self($this->modx, $method);
    }

    public function login(): string
    {
        return $this->option('login');
    }

    public function isTestMode(): bool
    {
        $fromProps = $this->fromProperties('test_mode');
        if ($fromProps !== '') {
            return in_array(strtolower($fromProps), ['1', 'true', 'yes'], true);
        }

        return (bool) $this->modx->getOption('msp3paymentskeleton_test_mode', null, true);
    }

    public function secret(): string
    {
        if ($this->isTestMode()) {
            // Test mode uses only the test secret: never send the live key to the test host.
            return $this->fromProperties('test_secret_key')
                ?: $this->fromProperties('test_secret')
                ?: (string) $this->modx->getOption('msp3paymentskeleton_test_secret_key', null, '');
        }

        return $this->secretFromMethodOrSetting();
    }

    public function webhookSecret(): string
    {
        $fromProps = $this->fromProperties('webhook_secret')
            ?: $this->fromProperties('secret')
            ?: $this->fromProperties('secret_key');
        if ($fromProps !== '') {
            return $fromProps;
        }
        // Same core fallback as MiniShop3 Payment::webhookSecret().
        $core = (string) $this->modx->getOption('ms3_payment_secret', null, '');
        if ($core !== '') {
            return $core;
        }

        return $this->secret();
    }

    public function currency(): string
    {
        $fromProps = $this->fromProperties('currency');
        if ($fromProps !== '') {
            return $fromProps;
        }

        return $this->isTestMode() ? 'TST' : 'RUB';
    }

    public function sendReceipt(): bool
    {
        return in_array(strtolower($this->option('payment_receipt')), ['1', 'true', 'yes', 'on'], true);
    }

    public function vatType(): string
    {
        $value = $this->option('vat_type', 'none');

        return $value !== '' ? $value : 'none';
    }

    public function paymentMethod(): string
    {
        $value = $this->option('payment_method', 'full_payment');

        return $value !== '' ? $value : 'full_payment';
    }

    public function deliveryPaymentObject(): int
    {
        return (int) $this->option('payment_object_delivery', '4') ?: 4;
    }

    public function isConfigured(): bool
    {
        return $this->login() !== '' && $this->secret() !== '';
    }

    public function client(): ApiClient
    {
        return new ApiClient($this->login(), $this->secret(), $this->isTestMode());
    }

    private function secretFromMethodOrSetting(): string
    {
        $fromProps = $this->fromProperties('secret')
            ?: $this->fromProperties('secret_key')
            ?: $this->fromProperties('webhook_secret');
        if ($fromProps !== '') {
            return $fromProps;
        }

        return (string) $this->modx->getOption('msp3paymentskeleton_secret_key', null, '');
    }

    /**
     * Delivery property first, then the package system setting.
     */
    private function option(string $key, string $default = ''): string
    {
        return $this->fromProperties($key)
            ?: (string) $this->modx->getOption('msp3paymentskeleton_' . $key, null, $default);
    }

    private function fromProperties(string $key): string
    {
        if (!$this->method instanceof msPayment) {
            return '';
        }
        $props = $this->method->get('properties');
        if (is_string($props) && $props !== '') {
            $decoded = json_decode($props, true);
            $props = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($props)) {
            return '';
        }
        $value = $props[$key] ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
