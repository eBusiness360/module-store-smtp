<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Test\Unit\Plugin;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Mail\TransportInterface;
use Magento\Store\Model\ScopeInterface;
use Maxcode\StoreSmtp\Model\EmailStoreContext;
use Maxcode\StoreSmtp\Plugin\StoreAwareEmailDisable;
use PHPUnit\Framework\TestCase;

class StoreAwareEmailDisableTest extends TestCase
{
    /**
     * Sending is disabled for store 6 only.
     */
    private function config(): ScopeConfigInterface
    {
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('isSetFlag')->willReturnCallback(
            static function ($path, $scopeType, $scopeCode = null): bool {
                self::assertSame('system/smtp/disable', $path);
                self::assertSame(ScopeInterface::SCOPE_STORE, $scopeType);
                return $scopeCode === 6;
            }
        );

        return $config;
    }

    public function testFlagIsReadForTheStoreOfTheEmail(): void
    {
        $context = new EmailStoreContext();
        $transport = $this->createMock(TransportInterface::class);
        $context->bindTransport($transport, 6);
        $sent = false;

        (new StoreAwareEmailDisable($this->config(), $context))
            ->aroundSendMessage($transport, static function () use (&$sent) {
                $sent = true;
            });

        self::assertFalse($sent);
    }

    public function testOtherStoresAndUnknownStoreAreSent(): void
    {
        $context = new EmailStoreContext();
        $plugin = new StoreAwareEmailDisable($this->config(), $context);
        $boundToStore2 = $this->createMock(TransportInterface::class);
        $context->bindTransport($boundToStore2, 2);
        $unbound = $this->createMock(TransportInterface::class);
        $count = 0;
        $proceed = static function () use (&$count) {
            $count++;
        };

        $plugin->aroundSendMessage($boundToStore2, $proceed);
        $plugin->aroundSendMessage($unbound, $proceed);

        self::assertSame(2, $count);
    }
}
