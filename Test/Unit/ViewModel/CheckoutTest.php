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

namespace Payone\CommercePlatformHyvaCheckout\Test\Unit\ViewModel;

use Magento\Checkout\Model\Session;
use Magento\Framework\Escaper;
use Magento\Framework\TestFramework\Unit\Helper\MockCreationTrait;
use Magento\Framework\UrlInterface;
use Magento\Payment\Helper\Data as PaymentHelper;
use Magento\Payment\Model\MethodInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Payone\CommercePlatform\Model\Method\PayoneMethod;
use Payone\CommercePlatform\Model\Payone;
use Payone\CommercePlatformHyvaCheckout\ViewModel\Checkout;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class CheckoutTest extends TestCase
{
    use MockCreationTrait;

    private function createViewModel(Quote $quote, array $available = [], array $configs = [], array $instructions = []): Checkout
    {
        $paymentHelper = $this->createStub(PaymentHelper::class);
        $paymentHelper->method('getMethodInstance')->willReturnCallback(
            function (string $code) use ($available, $configs, $instructions) {
                // a method class of another module (e.g. replaced by a preference) has no PAYONE frontend config
                $method = $this->createStub($code === Payone::METHOD_APPLEPAY ? MethodInterface::class : PayoneMethod::class);
                $method->method('isAvailable')->willReturn(in_array($code, $available, true));
                $method->method('getConfigData')->willReturnCallback(
                    static fn ($field) => $field === 'instructions' ? ($instructions[$code] ?? null) : null
                );
                if ($method instanceof PayoneMethod) {
                    $method->method('getFrontendConfig')->willReturn($configs[$code] ?? []);
                }
                return $method;
            }
        );
        $session = $this->createPartialMockWithReflection(Session::class, ['getQuote', 'getData']);
        $session->method('getQuote')->willReturn($quote);
        $session->method('getData')->willReturnCallback(
            static fn ($key, $clear = false) => $key === 'payone_cp_checkout_error_message' && $clear
                ? 'The payment could not be completed.'
                : null
        );
        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(static fn (string $path) => 'https://shop.test/'.$path.'/');
        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeHtml')->willReturnCallback(static fn ($value) => htmlspecialchars((string)$value));

        return new Checkout($paymentHelper, $session, $url, $escaper);
    }

    private function createQuoteStub(string $firstname = '', string $lastname = ''): Quote
    {
        $address = $this->createPartialMockWithReflection(Address::class, ['getFirstname', 'getLastname']);
        $address->method('getFirstname')->willReturn($firstname);
        $address->method('getLastname')->willReturn($lastname);
        $quote = $this->createPartialMockWithReflection(Quote::class, ['getQuoteCurrencyCode', 'getBillingAddress']);
        $quote->method('getQuoteCurrencyCode')->willReturn('EUR');
        $quote->method('getBillingAddress')->willReturn($address);
        return $quote;
    }

    public function testJsConfigWithTheAvailableMethods(): void
    {
        $viewModel = $this->createViewModel(
            $this->createQuoteStub(),
            [Payone::METHOD_PAYPAL, Payone::METHOD_DIRECT_DEBIT, Payone::METHOD_APPLEPAY],
            [Payone::METHOD_PAYPAL => ['sdk' => false], Payone::METHOD_CREDITCARD => ['not available']]
        );

        $this->assertSame([
            'currency' => 'EUR',
            'methods' => [
                Payone::METHOD_DIRECT_DEBIT => [],
                Payone::METHOD_PAYPAL => ['sdk' => false],
            ],
            'urls' => [
                'paymentData' => 'https://shop.test/payone_cp_hyva/payment/data/',
                'placeOrder' => 'https://shop.test/payone_cp_hyva/order/place/',
                'returned' => 'https://shop.test/payone_cp/onepage/returned/',
                'sdkOrder' => 'https://shop.test/payone_cp/paypal/sdkOrder/',
                'sdkComplete' => 'https://shop.test/payone_cp/paypal/sdkComplete/',
            ],
        ], $viewModel->getJsConfig());
    }

    public function testMethodConfigOnlyForPayoneMethods(): void
    {
        $viewModel = $this->createViewModel(
            $this->createQuoteStub(),
            [],
            [Payone::METHOD_DIRECT_DEBIT => ['requestBic' => true]]
        );

        $this->assertSame(['requestBic' => true], $viewModel->getMethodConfig(Payone::METHOD_DIRECT_DEBIT));
        $this->assertSame([], $viewModel->getMethodConfig(Payone::METHOD_APPLEPAY));
        $this->assertSame([], $viewModel->getMethodConfig('checkmo'));
    }

    public function testInstructionsEscapedWithLineBreaks(): void
    {
        $viewModel = $this->createViewModel(
            $this->createQuoteStub(),
            [],
            [],
            [Payone::METHOD_WERO => "Line 1\n<b>Line 2</b>", Payone::METHOD_PAYPAL => '  ']
        );

        $this->assertSame("Line 1<br />\n&lt;b&gt;Line 2&lt;/b&gt;", $viewModel->getInstructions(Payone::METHOD_WERO));
        $this->assertSame('', $viewModel->getInstructions(Payone::METHOD_PAYPAL));
        $this->assertSame('', $viewModel->getInstructions('checkmo'));
    }

    public function testDefaultAccountHolderFromTheBillingAddress(): void
    {
        $viewModel = $this->createViewModel($this->createQuoteStub('Max', 'Mustermann'));
        $this->assertSame('Max Mustermann', $viewModel->getDefaultAccountHolder());

        $viewModel = $this->createViewModel($this->createQuoteStub(str_repeat('Ä', 30), str_repeat('B', 30)));
        $this->assertSame(str_repeat('Ä', 30).' '.str_repeat('B', 19), $viewModel->getDefaultAccountHolder());

        $viewModel = $this->createViewModel($this->createQuoteStub());
        $this->assertSame('', $viewModel->getDefaultAccountHolder());
    }

    public function testCheckoutErrorMessageIsReadAndCleared(): void
    {
        $viewModel = $this->createViewModel($this->createQuoteStub());
        $this->assertSame('The payment could not be completed.', $viewModel->getCheckoutErrorMessage());
    }
}
