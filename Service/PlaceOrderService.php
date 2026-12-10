<?php
/**
 * PAYONE Commerce Platform Magento 2 Connector - Hyvä Checkout
 *
 * Copyright (c) 2026 PAYONE GmbH
 *
 * This source file is subject to the MIT License that is bundled
 * with this package in the file LICENSE.
 *
 * PHP version 8
 *
 * @category  Payone
 * @package   Payone_CommercePlatform_Magento2_Plugin
 * @author    FATCHIP GmbH <support@fatchip.de>
 * @copyright 2026 PAYONE GmbH
 * @license   https://opensource.org/licenses/MIT MIT License
 * @link      https://www.payone.de
 */

declare(strict_types=1);
namespace Payone\CommercePlatformHyvaCheckout\Service;

use Hyva\Checkout\Model\Magewire\Payment\AbstractPlaceOrderService;
use Magento\Framework\UrlInterface;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Model\Quote;

/**
 * Order placement of the PAYONE methods in Hyvä Checkout
 *
 * Hyvä places the order, then the customer continues with payone_cp/onepage/redirect of the PAYONE module - the same
 * controller as in the Luma checkout: it redirects to PAYONE / the payment provider if the payment request returned a
 * redirect URL (Wero, PayPal, ...) and to the success page otherwise (e.g. direct debit).
 */
class PlaceOrderService extends AbstractPlaceOrderService
{
    /**
     * Prefix of the payment method codes of the PAYONE module
     */
    private const METHOD_PREFIX = 'payone_cp_';

    /**
     * @param CartManagementInterface $cartManagement
     * @param UrlInterface $url
     */
    public function __construct(
        CartManagementInterface $cartManagement,
        private readonly UrlInterface $url,
    ) {
        parent::__construct($cartManagement);
    }

    /**
     * Handles every PAYONE method
     *
     * @param string $code
     * @return bool
     */
    public function canHandle(string $code): bool
    {
        return str_starts_with($code, self::METHOD_PREFIX);
    }

    /**
     * Always continues with the redirect controller of the PAYONE module
     *
     * @return bool
     */
    public function canRedirect(): bool
    {
        return true;
    }

    /**
     * Returns payone_cp/onepage/redirect
     *
     * @param Quote $quote
     * @param int|null $orderId
     * @return string
     */
    public function getRedirectUrl(Quote $quote, ?int $orderId = null): string
    {
        return $this->url->getUrl('payone_cp/onepage/redirect');
    }
}
