<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Model;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Turns whatever a caller passed as "store" (id, numeric string, code or store object) into a store view id.
 *
 * Returns null when nothing usable was given, and for the admin store (0): the native behaviour is kept then.
 */
class StoreIdResolver
{
    public function __construct(
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function resolve(mixed $store): ?int
    {
        if ($store instanceof StoreInterface) {
            $storeId = (int) $store->getId();
        } elseif (is_int($store)) {
            $storeId = $store;
        } elseif (is_string($store) && ctype_digit($store)) {
            $storeId = (int) $store;
        } elseif (is_string($store) && $store !== '') {
            try {
                $storeId = (int) $this->storeManager->getStore($store)->getId();
            } catch (NoSuchEntityException) {
                return null;
            }
        } else {
            return null;
        }

        return $storeId > 0 ? $storeId : null;
    }
}
