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

namespace Payone\CommercePlatformHyvaCheckout\Test\Unit\Plugin\Express;

use Hyva\Theme\Service\CurrentTheme;
use Payone\CommercePlatform\Block\Express\Button;
use Payone\CommercePlatformHyvaCheckout\Plugin\Express\UseHyvaButtonTemplate;
use PHPUnit\Framework\TestCase;

if (!class_exists(CurrentTheme::class)) {
    require_once __DIR__.'/../../_files/CurrentTheme.php';
}

class UseHyvaButtonTemplateTest extends TestCase
{
    public function testHyvaTemplateInAHyvaTheme(): void
    {
        $currentTheme = $this->createStub(CurrentTheme::class);
        $currentTheme->method('isHyva')->willReturn(true);
        $button = $this->createMock(Button::class);
        $button->expects($this->once())->method('setTemplate')
            ->with('Payone_CommercePlatformHyvaCheckout::express/button.phtml');

        (new UseHyvaButtonTemplate($currentTheme))->beforeToHtml($button);
    }

    public function testLumaTemplateStaysInOtherThemes(): void
    {
        $currentTheme = $this->createStub(CurrentTheme::class);
        $currentTheme->method('isHyva')->willReturn(false);
        $button = $this->createMock(Button::class);
        $button->expects($this->never())->method('setTemplate');

        (new UseHyvaButtonTemplate($currentTheme))->beforeToHtml($button);
    }
}
