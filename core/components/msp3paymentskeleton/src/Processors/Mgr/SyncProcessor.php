<?php

declare(strict_types=1);

namespace Msp3PaymentSkeleton\Processors\Mgr;

use MiniShop3\Controllers\Payment\PaymentWebhookEvent;
use MiniShop3\Model\msOrder;
use MiniShop3\Model\msPayment;
use MiniShop3\Services\Payment\PaymentAttemptStatus;
use MiniShop3\Services\Payment\PaymentLifecycleException;
use Msp3PaymentSkeleton\Api\WebhookParser;
use Msp3PaymentSkeleton\Exception\ProviderException;
use Msp3PaymentSkeleton\Service\AttemptReader;

class SyncProcessor extends BaseProcessor
{
    public function process()
    {
        if (!$this->checkWritePermissions()) {
            return $this->failure($this->modx->lexicon('permission_denied'));
        }
        $order = $this->requireOrder();
        if (!$order instanceof msOrder) {
            return $order;
        }
        $orderId = (int) $order->get('id');
        $methodId = (int) $order->get('payment_id');
        $attempts = $this->attempts()->listForOrder($orderId, $methodId);
        $settings = $this->settings($order);
        if (!$settings->isConfigured()) {
            return $this->success('', [
                'attempts' => $attempts,
                'note' => $this->modx->lexicon('msp3paymentskeleton.err_not_configured'),
            ]);
        }
        $attempt = $this->latestAttempt($orderId, $methodId) ?? [];
        $paymentId = AttemptReader::providerId($attempt);
        if ($paymentId === '') {
            return $this->success('', [
                'attempts' => $attempts,
                'note' => $this->modx->lexicon('msp3paymentskeleton.err_payment_id'),
            ]);
        }
        try {
            $response = $settings->client()->getPayment($paymentId);
        } catch (ProviderException $e) {
            $this->logger()->error('Sync failed', ['error' => $e->getMessage()]);
            return $this->failure($e->getMessage());
        }
        $note = $this->applyProviderResponse($order, $response, $attempt);
        if ($note !== '') {
            return $this->failure($note, $response);
        }

        return $this->success('', $response);
    }

    /**
     * Apply the provider status through the core webhook path, so order status,
     * events and idempotency stay in MiniShop3.
     *
     * @param array<string, mixed> $response
     * @param array<string, mixed> $attempt
     */
    private function applyProviderResponse(msOrder $order, array $response, array $attempt): string
    {
        $method = $this->modx->getObject(msPayment::class, (int) $order->get('payment_id'));
        $lifecycle = $this->lifecycle();
        if (!$method instanceof msPayment || $lifecycle === null) {
            return '';
        }
        $eventType = WebhookParser::attemptStatus(WebhookParser::kind($response));
        if ($eventType === null) {
            return '';
        }
        $externalId = (string) ($attempt['external_id'] ?? '');
        $event = new PaymentWebhookEvent(
            eventType: $eventType,
            externalId: $externalId !== '' ? $externalId : null,
            orderId: (int) $order->get('id'),
            amount: $eventType === PaymentAttemptStatus::PAID ? WebhookParser::amountRubles($response) : null,
            currency: WebhookParser::currency($response) ?: null,
            providerEventId: 'sync:' . $eventType . ':' . substr(sha1($externalId . '|' . $eventType), 0, 12),
            payload: WebhookParser::safePayload($response),
        );
        try {
            $lifecycle->applyWebhook($event, (int) $method->get('id'), (string) $method->get('class'));
        } catch (PaymentLifecycleException $e) {
            $this->logger()->error('Sync lifecycle failed', ['error' => $e->getMessage()]);

            return $this->modx->lexicon('msp3paymentskeleton.err_lifecycle') . ' ' . $e->getMessage();
        }
        return '';
    }
}
