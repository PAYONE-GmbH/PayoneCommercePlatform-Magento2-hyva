<?php
/**
 * PAYONE Commerce Platform Magento 2 Connector - Hyvä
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
namespace Payone\CommercePlatformHyvaCheckout\Plugin\Express;

use Hyva\Theme\Service\CurrentTheme;
use Payone\CommercePlatform\Block\Express\Button;

/**
 * PayPal Express button of the PAYONE module in a Hyvä theme: Alpine.js template instead of the Knockout/RequireJS one
 *
 * The PAYONE module adds the button to the shortcut buttons of the cart (Observer\AddExpressShortcut). The minicart
 * button of Hyvä themes comes from view/frontend/layout/hyva_default.xml of this module.
 */
class UseHyvaButtonTemplate
{
    /**
     * Template of this module
     */
    public const TEMPLATE = 'Payone_CommercePlatformHyvaCheckout::express/button.phtml';

    /**
     * @param CurrentTheme $currentTheme
     */
    public function __construct(
        private readonly CurrentTheme $currentTheme,
    ) {
    }

    /**
     * Switches the template before rendering if the current theme is a Hyvä theme
     *
     * @param Button $subject
     * @return void
     */
    public function beforeToHtml(Button $subject): void
    {
        if ($this->currentTheme->isHyva()) {
            $subject->setTemplate(self::TEMPLATE);
        }
    }
}
