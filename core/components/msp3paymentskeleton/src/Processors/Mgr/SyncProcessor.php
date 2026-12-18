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
        $paymentId = AttemptReader::providerId($this->latestAttempt($orderId, $methodId) ?? []);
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
        $note = $this->applyProviderResponse($order, $response, $paymentId);
        if ($note !== '') {
            $response['lifecycle_note'] = $note;
        }

        return $this->success('', $response);
    }

    /**
     * Apply the provider status through the core webhook path, so order status,
     * events and idempotency stay in MiniShop3.
     *
     * @param array<string, mixed> $response
     */
    private function applyProviderResponse(msOrder $order, array $response, string $paymentId): string
    {
        $method = $this->modx->getObject(msPayment::class, (int) $order->get('payment_id'));
        $lifecycle = $this->lifecycle();
        if (!$method instanceof msPayment || $lifecycle === null) {
            return '';
        }
        $eventType = match (WebhookParser::kind($response)) {
            WebhookParser::KIND_PAID => PaymentAttemptStatus::PAID,
            WebhookParser::KIND_AUTHORIZED => PaymentAttemptStatus::AUTHORIZED,
            WebhookParser::KIND_FAILED => PaymentAttemptStatus::FAILED,
            WebhookParser::KIND_CANCELLED => PaymentAttemptStatus::CANCELLED,
            default => null,
        };
        if ($eventType === null) {
            return '';
        }
        $event = new PaymentWebhookEvent(
            eventType: $eventType,
            externalId: $paymentId,
            orderId: (int) $order->get('id'),
            amount: $eventType === PaymentAttemptStatus::PAID ? WebhookParser::amountRubles($response) : null,
            currency: WebhookParser::currency($response) ?: null,
            providerEventId: 'sync:' . $eventType . ':' . substr(sha1($paymentId), 0, 12),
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
