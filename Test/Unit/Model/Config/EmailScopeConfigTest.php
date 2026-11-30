<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Test\Unit\Model\Config;

use Magento\Email\Model\Transport;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Store\Model\ScopeInterface;
use Maxcode\StoreSmtp\Model\Config\EmailScopeConfig;
use Maxcode\StoreSmtp\Model\EmailStoreContext;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

class EmailScopeConfigTest extends TestCase
{
    /**
     * Fake store configuration: default scope = server A, store 6 = server B.
     */
    private function storeConfig(): ScopeConfigInterface
    {
        $values = [
            '' => [
                'system/smtp/transport' => 'smtp',
                'system/smtp/host' => 'smtp-a.boutique.test',
                'system/smtp/port' => '465',
                'system/smtp/auth' => 'login',
                'system/smtp/ssl' => 'ssl',
                'system/smtp/username' => 'a@boutique.test',
                'system/smtp/password' => 'secret-a',
                'system/smtp/set_return_path' => '0',
                'web/unsecure/base_url' => 'https://a.boutique.test/',
            ],
            '6' => [
                'system/smtp/transport' => 'smtp',
                'system/smtp/host' => 'smtp-b.boutique.test',
                'system/smtp/port' => '587',
                'system/smtp/auth' => 'plain',
                'system/smtp/ssl' => 'tls',
                'system/smtp/username' => 'b@boutique.test',
                'system/smtp/password' => 'secret-b',
                'system/smtp/set_return_path' => '1',
                'web/unsecure/base_url' => 'https://b.boutique.test/',
            ],
        ];
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('getValue')->willReturnCallback(
            static fn ($path, $scopeType = 'default', $scopeCode = null) =>
                $values[(string) $scopeCode][$path] ?? $values[''][$path] ?? null
        );
        $config->method('isSetFlag')->willReturnCallback(
            static fn ($path, $scopeType = 'default', $scopeCode = null) =>
                (bool) ($values[(string) $scopeCode][$path] ?? $values[''][$path] ?? false)
        );

        return $config;
    }

    private function readerFor(?int $storeId): EmailScopeConfig
    {
        $context = new EmailStoreContext();
        $previous = $context->beginBuild($storeId);
        $reader = new EmailScopeConfig($this->storeConfig(), $context);
        $context->endBuild($previous);

        return $reader;
    }

    public function testSmtpPathsAreReadForTheStoreOfTheEmail(): void
    {
        $reader = $this->readerFor(6);

        self::assertSame(6, $reader->getStoreId());
        self::assertSame('smtp-b.boutique.test', $reader->getValue('system/smtp/host', ScopeInterface::SCOPE_STORE));
        self::assertSame('smtp-b.boutique.test', $reader->getValue('system/smtp/host', ScopeInterface::SCOPE_STORES));
        self::assertTrue($reader->isSetFlag('system/smtp/set_return_path', ScopeInterface::SCOPE_STORE));
    }

    public function testStoreIsFrozenWhenTheReaderIsCreated(): void
    {
        $context = new EmailStoreContext();
        $previous = $context->beginBuild(6);
        $reader = new EmailScopeConfig($this->storeConfig(), $context);
        $context->endBuild($previous);
        $context->beginBuild(null);

        self::assertSame('smtp-b.boutique.test', $reader->getValue('system/smtp/host', ScopeInterface::SCOPE_STORE));
    }

    public function testOtherPathsAndExplicitScopesAreUntouched(): void
    {
        $reader = $this->readerFor(6);

        self::assertSame('https://a.boutique.test/', $reader->getValue('web/unsecure/base_url', ScopeInterface::SCOPE_STORE));
        self::assertSame('smtp-a.boutique.test', $reader->getValue('system/smtp/host'));
        self::assertSame('smtp-a.boutique.test', $reader->getValue('system/smtp/host', ScopeInterface::SCOPE_STORE, 1));
    }

    public function testWithoutKnownStoreItBehavesNatively(): void
    {
        $reader = $this->readerFor(null);

        self::assertNull($reader->getStoreId());
        self::assertSame('smtp-a.boutique.test', $reader->getValue('system/smtp/host', ScopeInterface::SCOPE_STORE));
    }

    /**
     * The real native transport, given this reader, connects to the server of store 6 and not to the default one.
     */
    public function testNativeTransportUsesTheSmtpServerOfTheEmailStore(): void
    {
        $transport = new Transport(
            $this->createMock(EmailMessageInterface::class),
            $this->readerFor(6),
            new NullLogger()
        );
        $symfonyTransport = $transport->getTransport();

        self::assertInstanceOf(EsmtpTransport::class, $symfonyTransport);
        self::assertSame('smtp-b.boutique.test', $symfonyTransport->getStream()->getHost());
        self::assertSame(587, $symfonyTransport->getStream()->getPort());
        self::assertSame('b@boutique.test', $symfonyTransport->getUsername());
    }

    public function testNativeTransportWithoutStoreKeepsTheDefaultServer(): void
    {
        $transport = new Transport(
            $this->createMock(EmailMessageInterface::class),
            $this->readerFor(null),
            new NullLogger()
        );

        self::assertSame('smtp-a.boutique.test', $transport->getTransport()->getStream()->getHost());
    }
}
