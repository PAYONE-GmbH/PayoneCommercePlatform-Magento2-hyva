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

namespace Payone\CommercePlatformHyvaCheckout\Test\Unit\Service;

use Hyva\Checkout\Model\Magewire\Payment\AbstractPlaceOrderService;
use Magento\Framework\UrlInterface;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Model\Quote;
use Payone\CommercePlatform\Model\Payone;
use Payone\CommercePlatformHyvaCheckout\Service\PlaceOrderService;
use PHPUnit\Framework\TestCase;

if (!class_exists(AbstractPlaceOrderService::class)) {
    require_once __DIR__.'/../_files/AbstractPlaceOrderService.php';
}

class PlaceOrderServiceTest extends TestCase
{
    private function createService(): PlaceOrderService
    {
        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(static fn (string $path) => 'https://shop.test/'.$path.'/');
        return new PlaceOrderService($this->createStub(CartManagementInterface::class), $url);
    }

    public function testHandlesAllPayoneMethods(): void
    {
        $service = $this->createService();
        foreach (Payone::METHODS as $methodCode) {
            $this->assertTrue($service->canHandle($methodCode), $methodCode);
        }
        $this->assertFalse($service->canHandle('checkmo'));
        $this->assertFalse($service->canHandle('payone_creditcard'));
    }

    public function testContinuesWithTheRedirectControllerOfThePayoneModule(): void
    {
        $service = $this->createService();

        $this->assertTrue($service->canRedirect());
        $this->assertSame(
            'https://shop.test/payone_cp/onepage/redirect/',
            $service->getRedirectUrl($this->createStub(Quote::class), 100)
        );
    }
}
