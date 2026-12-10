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
namespace Payone\CommercePlatformHyvaCheckout\Controller\Payment;

use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\PaymentInterface;
use Payone\CommercePlatform\Model\Payone;

/**
 * Hyvä Checkout: saves the checkout input of a PAYONE method (IBAN, PayPal SDK flag, ...) in the quote payment
 *
 * Replaces the additional_data of set-payment-information of the Luma checkout: the JavaScript payment methods of
 * view/frontend/templates/checkout/page/js/payment-methods.phtml post it before the order is placed. The data is
 * assigned by PayoneMethod::assignData() of the PAYONE module like in Luma, the input of an earlier attempt
 * (INPUT_KEYS) is cleared first.
 *
 * URL: payone_cp_hyva/payment/data
 * POST: method, additional_data[<key>], form_key (validated by Magento for every POST of the frontend)
 */
class Data implements HttpPostActionInterface
{
    /**
     * Checkout input per method (ADDITIONAL_DATA_KEYS of the method classes of the PAYONE module)
     */
    private const INPUT_KEYS = [
        Payone::METHOD_DIRECT_DEBIT => ['bank_country', 'accountholder', 'iban', 'bic'],
        Payone::METHOD_PAYPAL => ['paypal_sdk'],
    ];

    /**
     * @param RequestInterface $request
     * @param Session $checkoutSession
     * @param CartRepositoryInterface $cartRepository
     * @param JsonFactory $jsonFactory
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly Session $checkoutSession,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly JsonFactory $jsonFactory,
    ) {
    }

    /**
     * Saves the payment method and its input
     *
     * @return Json
     */
    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        $methodCode = (string)$this->request->getParam('method');
        if (!in_array($methodCode, Payone::METHODS, true)) {
            return $result->setHttpResponseCode(400)
                ->setData(['error' => (string)__('The requested Payment Method is not available.')]);
        }

        try {
            $quote = $this->checkoutSession->getQuote();
            if (!$quote->getId()) {
                throw new LocalizedException(__('Your session has expired.'));
            }

            $payment = $quote->getPayment();
            foreach (self::INPUT_KEYS[$methodCode] ?? [] as $key) {
                $payment->unsAdditionalInformation($key);
            }
            $payment->importData([
                PaymentInterface::KEY_METHOD => $methodCode,
                PaymentInterface::KEY_ADDITIONAL_DATA => $this->getAdditionalData(),
            ]);
            $this->cartRepository->save($quote);
        } catch (LocalizedException $e) {
            return $result->setHttpResponseCode(400)->setData(['error' => $e->getMessage()]);
        }

        return $result->setData(['success' => true]);
    }

    /**
     * Returns the posted additional_data, only scalar values as strings
     *
     * @return array<string, string>
     */
    private function getAdditionalData(): array
    {
        $additionalData = $this->request->getParam('additional_data');
        if (!is_array($additionalData)) {
            return [];
        }

        $data = [];
        foreach ($additionalData as $key => $value) {
            if (is_string($key) && is_scalar($value)) {
                $data[$key] = (string)$value;
            }
        }
        return $data;
    }
}
