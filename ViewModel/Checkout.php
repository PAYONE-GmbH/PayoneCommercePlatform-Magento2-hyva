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
namespace Payone\CommercePlatformHyvaCheckout\ViewModel;

use Magento\Checkout\Model\Session;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Payment\Helper\Data as PaymentHelper;
use Payone\CommercePlatform\Model\Method\PayoneMethod;
use Payone\CommercePlatform\Model\Payone;

/**
 * Data of the Hyvä Checkout templates (view/frontend/templates/checkout)
 *
 * Counterpart of Model\Ui\ConfigProvider (window.checkoutConfig of the Luma checkout): the method specific values
 * come from PayoneMethod::getFrontendConfig() of the PAYONE module as well.
 */
class Checkout implements ArgumentInterface
{
    /**
     * PAYONE: account holder max. 50 characters
     */
    private const ACCOUNT_HOLDER_MAX_LENGTH = 50;

    /**
     * @param PaymentHelper $paymentHelper
     * @param Session $checkoutSession
     * @param UrlInterface $url
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly PaymentHelper $paymentHelper,
        private readonly Session $checkoutSession,
        private readonly UrlInterface $url,
        private readonly Escaper $escaper,
    ) {
    }

    /**
     * Returns the config of the JavaScript payment methods: URLs, currency, config of every available PAYONE method
     *
     * @return array
     */
    public function getJsConfig(): array
    {
        $quote = $this->checkoutSession->getQuote();
        $methods = [];
        foreach (Payone::METHODS as $methodCode) {
            $method = $this->paymentHelper->getMethodInstance($methodCode);
            if ($method instanceof PayoneMethod && $method->isAvailable($quote)) {
                $methods[$methodCode] = $method->getFrontendConfig();
            }
        }

        return [
            'currency' => (string)$quote->getQuoteCurrencyCode(),
            'methods' => $methods,
            'urls' => [
                'paymentData' => $this->url->getUrl('payone_cp_hyva/payment/data'),
                'placeOrder' => $this->url->getUrl('payone_cp_hyva/order/place'),
                'returned' => $this->url->getUrl('payone_cp/onepage/returned'),
                'sdkOrder' => $this->url->getUrl('payone_cp/paypal/sdkOrder'),
                'sdkComplete' => $this->url->getUrl('payone_cp/paypal/sdkComplete'),
            ],
        ];
    }

    /**
     * Returns the frontend config of one method (PayoneMethod::getFrontendConfig()), empty if it is no PAYONE method
     *
     * @param string $methodCode
     * @return array
     */
    public function getMethodConfig(string $methodCode): array
    {
        if (!in_array($methodCode, Payone::METHODS, true)) {
            return [];
        }
        $method = $this->paymentHelper->getMethodInstance($methodCode);
        return $method instanceof PayoneMethod ? $method->getFrontendConfig() : [];
    }

    /**
     * Returns the instructions of the method as HTML (escaped, line breaks as <br>), empty if there are none
     *
     * @param string $methodCode
     * @return string
     */
    public function getInstructions(string $methodCode): string
    {
        if (!in_array($methodCode, Payone::METHODS, true)) {
            return '';
        }
        $method = $this->paymentHelper->getMethodInstance($methodCode);
        $instructions = trim((string)$method->getConfigData('instructions'));
        return $instructions === '' ? '' : nl2br($this->escaper->escapeHtml($instructions));
    }

    /**
     * Returns the message of a payment that was cancelled or failed at the payment provider - read once, then cleared
     *
     * Set by Controller\Onepage\Returned of the PAYONE module (in Luma shown by the checkout JS via ConfigProvider).
     *
     * @return string
     */
    public function getCheckoutErrorMessage(): string
    {
        return (string)$this->checkoutSession->getData('payone_cp_checkout_error_message', true);
    }

    /**
     * Returns the name of the billing address as default account holder (direct debit)
     *
     * @return string
     */
    public function getDefaultAccountHolder(): string
    {
        $address = $this->checkoutSession->getQuote()->getBillingAddress();
        $name = trim($address->getFirstname().' '.$address->getLastname());
        return mb_substr($name, 0, self::ACCOUNT_HOLDER_MAX_LENGTH);
    }
}
