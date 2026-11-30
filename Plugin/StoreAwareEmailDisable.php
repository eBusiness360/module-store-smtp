<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Plugin;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Mail\TransportInterface;
use Magento\Store\Model\ScopeInterface;
use Maxcode\StoreSmtp\Model\EmailStoreContext;

/**
 * "Disable Email Communications" (system/smtp/disable) read for the store of the email.
 *
 * Replaces the native plugin Magento\Email\Model\Mail\TransportInterfacePlugin ("EmailDisable"), which reads the
 * flag for the active store only. When the store of the email is not known, the check is the native one.
 */
class StoreAwareEmailDisable
{
    private const XML_PATH_DISABLE = 'system/smtp/disable';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EmailStoreContext $emailStoreContext
    ) {
    }

    /**
     * @param TransportInterface $subject
     * @param callable $proceed
     * @return void
     */
    public function aroundSendMessage(TransportInterface $subject, callable $proceed)
    {
        $storeId = $this->emailStoreContext->getTransportStoreId($subject);
        if (!$this->scopeConfig->isSetFlag(self::XML_PATH_DISABLE, ScopeInterface::SCOPE_STORE, $storeId)) {
            $proceed();
        }
    }
}
