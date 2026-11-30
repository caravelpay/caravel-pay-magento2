<?php
declare(strict_types=1);

namespace Caravel\Pay\Model;

use Magento\Payment\Model\MethodInterface;
use Magento\Quote\Api\Data\CartInterface;

/**
 * Plugin on the payment method's isAvailable(): Caravel Pay shows only while the store is
 * connected and its merchant is active (status cached for a few minutes).
 */
class Availability
{
    /** @var Service */
    private $service;

    public function __construct(Service $service)
    {
        $this->service = $service;
    }

    public function afterIsAvailable(MethodInterface $subject, $result, ?CartInterface $quote = null)
    {
        if (!$result || Service::CODE !== $subject->getCode()) {
            return $result;
        }
        if (null !== $quote) {
            $rawCurrency = method_exists($quote, 'getQuoteCurrencyCode')
                ? $quote->getQuoteCurrencyCode()
                : (method_exists($quote, 'getCurrency') && $quote->getCurrency() ? $quote->getCurrency()->getQuoteCurrencyCode() : '');
            $currency = \CaravelPay\Currency::code((string) $rawCurrency);
            if (!\CaravelPay\Currency::isSupported($currency)) {
                return false;
            }
        }
        // Test mode (1.2.3): only the developer IP addresses see it, so a real buyer never reaches a test checkout.
        if ($this->service->testMode() && !$this->service->testVisible()) {
            return false;
        }
        try {
            return $this->service->connection()->checkoutReady();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
