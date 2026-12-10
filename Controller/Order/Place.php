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
namespace Payone\CommercePlatformHyvaCheckout\Controller\Order;

use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Payone\CommercePlatform\Model\Payone;
use Psr\Log\LoggerInterface;

/**
 * Hyvä Checkout: places the order for payment flows that start in a button of the payment provider
 *
 * The PayPal JavaScript SDK needs the PAYONE PayPal order id in its createOrder callback, so the Magento order is
 * placed there - not by the "Place Order" button of Hyvä (same as the Luma checkout, paypal-cp-method.js).
 * The quote has already been saved by Hyvä (addresses, shipping) and by Controller\Payment\Data (method, input).
 * Afterwards the JavaScript continues with payone_cp/paypal/sdkOrder.
 *
 * URL: payone_cp_hyva/order/place - only for the methods of ALLOWED_METHODS, POST with form_key.
 */
class Place implements HttpPostActionInterface
{
    /**
     * Methods that may place the order through this controller
     */
    private const ALLOWED_METHODS = [Payone::METHOD_PAYPAL];

    /**
     * @param Session $checkoutSession
     * @param CartRepositoryInterface $cartRepository
     * @param CartManagementInterface $cartManagement
     * @param JsonFactory $jsonFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Session $checkoutSession,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly CartManagementInterface $cartManagement,
        private readonly JsonFactory $jsonFactory,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Places the order of the current quote
     *
     * @return Json
     */
    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        try {
            $quote = $this->checkoutSession->getQuote();
            if (!$quote->getId()) {
                throw new LocalizedException(__('Your session has expired.'));
            }
            if (!in_array((string)$quote->getPayment()->getMethod(), self::ALLOWED_METHODS, true)) {
                throw new LocalizedException(__('The requested Payment Method is not available.'));
            }

            if (!$quote->getCustomerId()) {
                $quote->setCheckoutMethod(CartManagementInterface::METHOD_GUEST);
                $this->cartRepository->save($quote);
            }
            // sets the last order of the checkout session (read by payone_cp/paypal/sdkOrder)
            $this->cartManagement->placeOrder((int)$quote->getId());
        } catch (LocalizedException $e) {
            return $result->setHttpResponseCode(400)->setData(['error' => $e->getMessage()]);
        } catch (\Exception $e) {
            $this->logger->error('PAYONE Hyvä Checkout: order not placed - '.$e->getMessage());
            return $result->setHttpResponseCode(500)->setData([
                'error' => (string)__(
                    'The order could not be placed. Please try again or choose another payment method.'
                ),
            ]);
        }

        return $result->setData(['success' => true]);
    }
}
