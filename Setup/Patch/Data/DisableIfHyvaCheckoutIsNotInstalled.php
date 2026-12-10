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
namespace Payone\CommercePlatformHyvaCheckout\Setup\Patch\Data;

use Magento\Framework\Module\Manager;
use Magento\Framework\Module\Status;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Disables this module in a shop without Hyvä Checkout (e.g. installed together with the PAYONE module by mistake)
 */
class DisableIfHyvaCheckoutIsNotInstalled implements DataPatchInterface
{
    /**
     * @param Manager $moduleManager
     * @param Status $moduleStatus
     */
    public function __construct(
        private readonly Manager $moduleManager,
        private readonly Status $moduleStatus,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(): self
    {
        if (!$this->moduleManager->isEnabled('Hyva_Checkout')) {
            $this->moduleStatus->setIsEnabled(false, ['Payone_CommercePlatformHyvaCheckout']);
        }
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }
}
