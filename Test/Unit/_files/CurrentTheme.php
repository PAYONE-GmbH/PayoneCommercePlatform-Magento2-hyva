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

namespace Hyva\Theme\Service;

/**
 * Minimal stand-in of the class of the Hyvä theme module (not installed for the unit tests)
 *
 * Only loaded by Test\Unit\Plugin\Express\UseHyvaButtonTemplateTest if the Hyvä theme module is not installed.
 */
class CurrentTheme
{
    /**
     * @return bool
     */
    public function isHyva(): bool
    {
        return false;
    }
}
