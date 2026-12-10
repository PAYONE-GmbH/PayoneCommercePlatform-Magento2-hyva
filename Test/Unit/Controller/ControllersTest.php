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

namespace Payone\CommercePlatformHyvaCheckout\Test\Unit\Controller;

use Magento\Checkout\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\TestFramework\Unit\Helper\MockCreationTrait;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Payment;
use Payone\CommercePlatform\Model\Payone;
use Payone\CommercePlatformHyvaCheckout\Controller\Order\Place;
use Payone\CommercePlatformHyvaCheckout\Controller\Payment\Data;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Controllers payone_cp_hyva/payment/data and payone_cp_hyva/order/place
 */
#[AllowMockObjectsWithoutExpectations]
class ControllersTest extends TestCase
{
    use MockCreationTrait;

    private Json $json;
    private JsonFactory $jsonFactory;
    private Quote&MockObject $quote;
    private Payment&MockObject $payment;
    private Session&MockObject $session;

    protected function setUp(): void
    {
        $this->json = new class extends Json {
            public array $data = [];
            public int $code = 200;

            public function __construct()
            {
            }

            public function setData($data, $cycleCheck = false, $options = [])
            {
                $this->data = $data;
                return $this;
            }

            public function setHttpResponseCode($httpCode)
            {
                $this->code = $httpCode;
                return $this;
            }
        };
        $this->jsonFactory = $this->createStub(JsonFactory::class);
        $this->jsonFactory->method('create')->willReturn($this->json);

        $this->payment = $this->createPartialMockWithReflection(
            Payment::class,
            ['importData', 'unsAdditionalInformation', 'getMethod']
        );
        $this->quote = $this->createPartialMockWithReflection(
            Quote::class,
            ['getId', 'getPayment', 'getCustomerId', 'setCheckoutMethod']
        );
        $this->quote->method('getPayment')->willReturn($this->payment);
        $this->session = $this->createPartialMockWithReflection(Session::class, ['getQuote']);
        $this->session->method('getQuote')->willReturn($this->quote);
    }

    private function createRequest(array $params): RequestInterface
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(static fn (string $key) => $params[$key] ?? null);
        return $request;
    }

    private function createPaymentData(array $params, ?CartRepositoryInterface $cartRepository = null): Data
    {
        return new Data(
            $this->createRequest($params),
            $this->session,
            $cartRepository ?? $this->createStub(CartRepositoryInterface::class),
            $this->jsonFactory
        );
    }

    public function testPaymentDataClearsTheOldInputAndAssignsTheNewOne(): void
    {
        $this->quote->method('getId')->willReturn(5);
        $cleared = [];
        $this->payment->method('unsAdditionalInformation')->willReturnCallback(
            function ($key) use (&$cleared) {
                $cleared[] = $key;
                return $this->payment;
            }
        );
        $this->payment->expects($this->once())->method('importData')->with([
            'method' => Payone::METHOD_DIRECT_DEBIT,
            'additional_data' => ['iban' => 'DE02120300000000202051', 'accountholder' => 'Max Muster'],
        ]);
        $cartRepository = $this->createMock(CartRepositoryInterface::class);
        $cartRepository->expects($this->once())->method('save')->with($this->quote);

        $this->createPaymentData([
            'method' => Payone::METHOD_DIRECT_DEBIT,
            'additional_data' => [
                'iban' => 'DE02120300000000202051',
                'accountholder' => 'Max Muster',
                'nested' => ['not' => 'scalar'],
            ],
        ], $cartRepository)->execute();

        $this->assertSame(['bank_country', 'accountholder', 'iban', 'bic'], $cleared);
        $this->assertSame(['success' => true], $this->json->data);
    }

    public function testPaymentDataWithoutInput(): void
    {
        $this->quote->method('getId')->willReturn(5);
        $this->payment->expects($this->once())->method('unsAdditionalInformation')->with('paypal_sdk');
        $this->payment->expects($this->once())->method('importData')
            ->with(['method' => Payone::METHOD_PAYPAL, 'additional_data' => []]);

        $this->createPaymentData(['method' => Payone::METHOD_PAYPAL])->execute();

        $this->assertSame(['success' => true], $this->json->data);
    }

    public function testPaymentDataOnlyForPayoneMethods(): void
    {
        $this->payment->expects($this->never())->method('importData');

        $this->createPaymentData(['method' => 'checkmo'])->execute();

        $this->assertSame(400, $this->json->code);
        $this->assertSame(['error' => 'The requested Payment Method is not available.'], $this->json->data);
    }

    public function testPaymentDataWithoutQuote(): void
    {
        $this->quote->method('getId')->willReturn(null);
        $this->payment->expects($this->never())->method('importData');

        $this->createPaymentData(['method' => Payone::METHOD_WERO])->execute();

        $this->assertSame(400, $this->json->code);
        $this->assertSame(['error' => 'Your session has expired.'], $this->json->data);
    }

    public function testPaymentDataMethodNotAvailable(): void
    {
        $this->quote->method('getId')->willReturn(5);
        $this->payment->method('importData')
            ->willThrowException(new LocalizedException(__('The requested Payment Method is not available.')));

        $this->createPaymentData(['method' => Payone::METHOD_WERO])->execute();

        $this->assertSame(400, $this->json->code);
        $this->assertSame(['error' => 'The requested Payment Method is not available.'], $this->json->data);
    }

    private function createPlaceOrder(
        CartManagementInterface $cartManagement,
        ?CartRepositoryInterface $cartRepository = null,
        ?LoggerInterface $logger = null
    ): Place {
        return new Place(
            $this->session,
            $cartRepository ?? $this->createStub(CartRepositoryInterface::class),
            $cartManagement,
            $this->jsonFactory,
            $logger ?? $this->createStub(LoggerInterface::class)
        );
    }

    public function testPlaceOrderForAGuest(): void
    {
        $this->quote->method('getId')->willReturn(7);
        $this->quote->method('getCustomerId')->willReturn(null);
        $this->quote->expects($this->once())->method('setCheckoutMethod')->with(CartManagementInterface::METHOD_GUEST);
        $this->payment->method('getMethod')->willReturn(Payone::METHOD_PAYPAL);
        $cartRepository = $this->createMock(CartRepositoryInterface::class);
        $cartRepository->expects($this->once())->method('save')->with($this->quote);
        $cartManagement = $this->createMock(CartManagementInterface::class);
        $cartManagement->expects($this->once())->method('placeOrder')->with(7)->willReturn(100);

        $this->createPlaceOrder($cartManagement, $cartRepository)->execute();

        $this->assertSame(['success' => true], $this->json->data);
    }

    public function testPlaceOrderForACustomer(): void
    {
        $this->quote->method('getId')->willReturn(7);
        $this->quote->method('getCustomerId')->willReturn(3);
        $this->quote->expects($this->never())->method('setCheckoutMethod');
        $this->payment->method('getMethod')->willReturn(Payone::METHOD_PAYPAL);
        $cartManagement = $this->createMock(CartManagementInterface::class);
        $cartManagement->expects($this->once())->method('placeOrder')->with(7)->willReturn(100);

        $this->createPlaceOrder($cartManagement)->execute();

        $this->assertSame(['success' => true], $this->json->data);
    }

    public function testPlaceOrderOnlyForAllowedMethods(): void
    {
        $this->quote->method('getId')->willReturn(7);
        $this->payment->method('getMethod')->willReturn(Payone::METHOD_DIRECT_DEBIT);
        $cartManagement = $this->createMock(CartManagementInterface::class);
        $cartManagement->expects($this->never())->method('placeOrder');

        $this->createPlaceOrder($cartManagement)->execute();

        $this->assertSame(400, $this->json->code);
        $this->assertSame(['error' => 'The requested Payment Method is not available.'], $this->json->data);
    }

    public function testPlaceOrderWithoutQuote(): void
    {
        $this->quote->method('getId')->willReturn(null);
        $cartManagement = $this->createMock(CartManagementInterface::class);
        $cartManagement->expects($this->never())->method('placeOrder');

        $this->createPlaceOrder($cartManagement)->execute();

        $this->assertSame(400, $this->json->code);
        $this->assertSame(['error' => 'Your session has expired.'], $this->json->data);
    }

    public function testPlaceOrderRefusedByThePayment(): void
    {
        $this->quote->method('getId')->willReturn(7);
        $this->quote->method('getCustomerId')->willReturn(3);
        $this->payment->method('getMethod')->willReturn(Payone::METHOD_PAYPAL);
        $cartManagement = $this->createStub(CartManagementInterface::class);
        $cartManagement->method('placeOrder')
            ->willThrowException(new LocalizedException(__('The payment could not be started.')));

        $this->createPlaceOrder($cartManagement)->execute();

        $this->assertSame(400, $this->json->code);
        $this->assertSame(['error' => 'The payment could not be started.'], $this->json->data);
    }

    public function testPlaceOrderUnexpectedErrorIsLoggedNotShown(): void
    {
        $this->quote->method('getId')->willReturn(7);
        $this->quote->method('getCustomerId')->willReturn(3);
        $this->payment->method('getMethod')->willReturn(Payone::METHOD_PAYPAL);
        $cartManagement = $this->createStub(CartManagementInterface::class);
        $cartManagement->method('placeOrder')->willThrowException(new \RuntimeException('SQLSTATE secret'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')
            ->with('PAYONE Hyvä Checkout: order not placed - SQLSTATE secret');

        $this->createPlaceOrder($cartManagement, null, $logger)->execute();

        $this->assertSame(500, $this->json->code);
        $this->assertSame(
            ['error' => 'The order could not be placed. Please try again or choose another payment method.'],
            $this->json->data
        );
    }
}
