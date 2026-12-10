<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Plugin;

use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Mail\TransportInterface;
use Maxcode\StoreSmtp\Model\Config;
use Maxcode\StoreSmtp\Model\EmailStoreContext;
use Maxcode\StoreSmtp\Model\StoreIdResolver;

/**
 * Notes the store of each email on the native message builder, the place every Magento email goes through
 * (order, invoice, shipment, credit memo, resend from the admin, cron and asynchronous sending, customer
 * account, contact form, newsletter queue...).
 *
 * Callers already give that store to the builder: setTemplateOptions(['store' => $storeId]) and, for the
 * sender identity, setFromByScope($from, $storeId). Nothing is changed in what they pass.
 *
 * When the module is disabled nothing is noted: every email then follows Magento's native behaviour.
 */
class CaptureEmailStore
{
    public function __construct(
        private readonly EmailStoreContext $emailStoreContext,
        private readonly StoreIdResolver $storeIdResolver,
        private readonly Config $config
    ) {
    }

    /**
     * @param TransportBuilder $subject
     * @param mixed $templateOptions
     * @return null
     */
    public function beforeSetTemplateOptions(TransportBuilder $subject, $templateOptions)
    {
        if (!$this->config->isEnabled()) {
            return null;
        }
        $storeId = is_array($templateOptions) ? $this->storeIdResolver->resolve($templateOptions['store'] ?? null) : null;
        if ($storeId !== null) {
            $this->emailStoreContext->setBuilderStore($subject, EmailStoreContext::SOURCE_TEMPLATE, $storeId);
        }

        return null;
    }

    /**
     * @param TransportBuilder $subject
     * @param mixed $from
     * @param mixed $scopeId
     * @return null
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeSetFromByScope(TransportBuilder $subject, $from, $scopeId = null)
    {
        if (!$this->config->isEnabled()) {
            return null;
        }
        $storeId = $this->storeIdResolver->resolve($scopeId);
        if ($storeId !== null) {
            $this->emailStoreContext->setBuilderStore($subject, EmailStoreContext::SOURCE_SENDER, $storeId);
        }

        return null;
    }

    /**
     * Creates the transport "inside" the store of the email, then remembers that store for the sending step.
     *
     * @param TransportBuilder $subject
     * @param callable $proceed
     * @return TransportInterface
     */
    public function aroundGetTransport(TransportBuilder $subject, callable $proceed)
    {
        $storeId = $this->emailStoreContext->takeBuilderStore($subject);
        $previous = $this->emailStoreContext->beginBuild($storeId);
        try {
            $transport = $proceed();
        } finally {
            $this->emailStoreContext->endBuild($previous);
        }

        if ($storeId !== null && is_object($transport)) {
            $this->emailStoreContext->bindTransport($transport, $storeId);
        }

        return $transport;
    }
}
