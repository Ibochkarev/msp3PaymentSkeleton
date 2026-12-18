<?php

declare(strict_types=1);

namespace Msp3PaymentSkeleton\Service;

use MiniShop3\Model\msOrder;
use MODX\Revolution\modX;

final class CustomerContacts
{
    public function __construct(private readonly modX $modx)
    {
    }

    public function email(msOrder $order): string
    {
        $email = $this->addressValue($order, 'email');

        return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }

    public function phone(msOrder $order): string
    {
        return self::normalizePhone($this->addressValue($order, 'phone'));
    }

    /**
     * Stored order address first, then the linked msOrderAddress.
     */
    private function addressValue(msOrder $order, string $field): string
    {
        $address = $this->modx->getObject('MiniShop3\Model\msOrderAddress', ['order_id' => $order->get('id')]);
        $value = $address ? (string) $address->get($field) : '';
        if ($value !== '') {
            return $value;
        }
        $linked = $order->getOne('Address');

        return $linked ? (string) $linked->get($field) : '';
    }

    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (strlen($digits) === 10) {
            $digits = '7' . $digits;
        }
        if (strlen($digits) === 11 && $digits[0] === '8') {
            $digits = '7' . substr($digits, 1);
        }
        if (preg_match('/^[78]\d{10}$/', $digits)) {
            return $digits;
        }

        return '';
    }
}
