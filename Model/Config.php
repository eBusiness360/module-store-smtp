<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Main switch of the module. Read at default scope: with No, every email keeps Magento's native behaviour.
 */
class Config
{
    public const XML_PATH_ENABLED = 'maxcode_store_smtp/general/enabled';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }
}
