<?php

declare(strict_types=1);

namespace Msp3PaymentSkeleton\Processors\Mgr;

use MiniShop3\Model\msOrder;
use MiniShop3\Services\Payment\PaymentAttemptStatus;
use MiniShop3\Services\Payment\PaymentLifecycleException;
use Msp3PaymentSkeleton\Exception\ProviderException;

class CancelProcessor extends BaseProcessor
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
        $attempt = $this->latestAttempt((int) $order->get('id'), (int) $order->get('payment_id'));
        $paymentId = $attempt !== null ? AttemptReader::providerId($attempt) : '';
        if ($paymentId === '') {
            return $this->failure($this->modx->lexicon('msp3paymentskeleton.err_payment_id'));
        }
        $lifecycle = $this->lifecycle();
        if ($lifecycle === null) {
            return $this->failure($this->modx->lexicon('msp3paymentskeleton.err_lifecycle'));
        }
        if (!in_array((string) ($attempt['status'] ?? ''), [PaymentAttemptStatus::PENDING, PaymentAttemptStatus::AUTHORIZED], true)) {
            return $this->failure($this->modx->lexicon('msp3paymentskeleton.err_cancel_status'));
        }
        try {
            $response = $this->settings($order)->client()->cancelPayment($paymentId);
        } catch (ProviderException $e) {
            $this->logger()->error('Cancel failed', ['error' => $e->getMessage()]);
            return $this->failure($e->getMessage());
        }
        try {
            $lifecycle->markCancelled((int) $attempt['id'], 'cancel:' . substr(sha1($paymentId), 0, 12));
        } catch (PaymentLifecycleException $e) {
            $this->logger()->error('Cancel sent but lifecycle failed', ['error' => $e->getMessage()]);
            return $this->failure($this->modx->lexicon('msp3paymentskeleton.err_lifecycle') . ' ' . $e->getMessage());
        }

        return $this->success('', $response);
    }
}
