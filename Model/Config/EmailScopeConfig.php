<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Maxcode\StoreSmtp\Model\EmailStoreContext;

/**
 * Configuration reader given to each native transport (Magento\Email\Model\Transport).
 *
 * The native transport reads system/smtp/* "for the store" without saying which one, so it gets the store that
 * happens to be active: the admin when an invoice is sent from the back office, the default store in cron. This
 * reader is created together with the transport (shared="false"), notes the store of the email at that moment
 * and answers system/smtp/* questions for that store. Any other path, or any explicit scope, is passed through
 * untouched; without a known store it behaves exactly like the native reader.
 */
class EmailScopeConfig implements ScopeConfigInterface
{
    private const SMTP_PATH_PREFIX = 'system/smtp/';

    private readonly ?int $storeId;

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        EmailStoreContext $emailStoreContext
    ) {
        $this->storeId = $emailStoreContext->getBuildingStoreId();
    }

    /**
     * Store view this reader answers for, or null when it behaves natively.
     */
    public function getStoreId(): ?int
    {
        return $this->storeId;
    }

    /**
     * @inheritdoc
     */
    public function getValue($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        return $this->scopeConfig->getValue($path, $scopeType, $this->resolveScopeCode($path, $scopeType, $scopeCode));
    }

    /**
     * @inheritdoc
     */
    public function isSetFlag($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        return $this->scopeConfig->isSetFlag(
            $path,
            $scopeType,
            $this->resolveScopeCode($path, $scopeType, $scopeCode)
        );
    }

    /**
     * @param string|null $path
     * @param string $scopeType
     * @param mixed $scopeCode
     * @return mixed
     */
    private function resolveScopeCode($path, $scopeType, $scopeCode)
    {
        if ($this->storeId === null
            || $scopeCode !== null
            || !in_array($scopeType, [ScopeInterface::SCOPE_STORE, ScopeInterface::SCOPE_STORES], true)
            || !str_starts_with((string) $path, self::SMTP_PATH_PREFIX)
        ) {
            return $scopeCode;
        }

        return $this->storeId;
    }
}
