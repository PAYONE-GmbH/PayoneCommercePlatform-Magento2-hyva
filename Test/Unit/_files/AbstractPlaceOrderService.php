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

namespace Hyva\Checkout\Model\Magewire\Payment;

use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Model\Quote;

/**
 * Minimal stand-in of the class of Hyvä Checkout (commercial, not installed for the unit tests)
 *
 * Only loaded by Test\Unit\Service\PlaceOrderServiceTest if Hyvä Checkout is not installed. Constructor and methods as
 * used by public adapters (e.g. mollie/magento2-hyva-checkout).
 */
abstract class AbstractPlaceOrderService
{
    /**
     * @param CartManagementInterface $cartManagement
     */
    public function __construct(protected CartManagementInterface $cartManagement)
    {
    }

    /**
     * @return bool
     */
    public function canRedirect(): bool
    {
        return false;
    }

    /**
     * @param Quote $quote
     * @param int|null $orderId
     * @return string
     */
    public function getRedirectUrl(Quote $quote, ?int $orderId = null): string
    {
        return '';
    }
}
