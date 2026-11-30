<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Test\Integration;

use Magento\Email\Model\Transport;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Mail\TransportInterface;
use Magento\Framework\Mail\TransportInterfaceFactory;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Maxcode\StoreSmtp\Model\Config\EmailScopeConfig;
use PHPUnit\Framework\TestCase;

/**
 * Real DI, real TransportBuilder, real native transport.
 *
 * The active store of the test is the default store view, configured with server A. The email belongs to a second
 * store view (fixture_second_store), configured with server B: without the module the native transport would use
 * server A. Nothing is sent: the tests read the server the transport would connect to, and the "disable" tests
 * point to a closed port so that a send attempt fails.
 *
 * Magento replaces class-level config fixtures by method-level ones, so each test lists all of its fixtures.
 *
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
class StoreSmtpTest extends TestCase
{
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    /**
     * The integration framework prefers mocks for TransportBuilder and TransportInterface: build the real classes
     * (with their plugins, through the generated interceptor) and a factory that creates the native transport.
     *
     * @param int $storeId store of the email; 0 (admin) means "no store of its own"
     */
    private function buildTransport(int $storeId): TransportInterface
    {
        /** @var TransportBuilder $builder */
        $builder = $this->objectManager->create(
            TransportBuilder::class . '\Interceptor',
            [
                'mailTransportFactory' => $this->objectManager->create(
                    TransportInterfaceFactory::class,
                    ['instanceName' => Transport::class]
                ),
            ]
        );

        return $builder->setTemplateIdentifier('contact_email_email_template')
            ->setTemplateOptions(['area' => 'frontend', 'store' => $storeId])
            ->setTemplateVars(['data' => new DataObject(['name' => 'Client', 'email' => 'client@boutique.test',
                'telephone' => '01 23 45 67 89', 'comment' => 'Test'])])
            ->setFromByScope(['email' => 'boutique@boutique.test', 'name' => 'Ma Boutique'], $storeId ?: null)
            ->addTo('client@boutique.test')
            ->getTransport();
    }

    private function secondStoreId(): int
    {
        return (int) $this->objectManager->get(StoreManagerInterface::class)
            ->getStore('fixture_second_store')->getId();
    }

    /**
     * @magentoDataFixture Magento/Store/_files/second_store.php
     */
    public function testActiveStoreIsNotTheStoreOfTheEmail(): void
    {
        self::assertNotSame(
            $this->secondStoreId(),
            (int) $this->objectManager->get(StoreManagerInterface::class)->getStore()->getId()
        );
    }

    /**
     * @magentoDataFixture Magento/Store/_files/second_store.php
     */
    public function testNativeTransportGetsTheStoreAwareConfigReader(): void
    {
        $transport = $this->buildTransport($this->secondStoreId());
        self::assertInstanceOf(Transport::class, $transport);

        $reader = (new \ReflectionProperty(Transport::class, 'scopeConfig'))->getValue($transport);
        self::assertInstanceOf(EmailScopeConfig::class, $reader);
        self::assertSame($this->secondStoreId(), $reader->getStoreId());
    }

    /**
     * @magentoDataFixture Magento/Store/_files/second_store.php
     * @magentoConfigFixture default_store system/smtp/transport smtp
     * @magentoConfigFixture default_store system/smtp/host smtp-a.boutique.test
     * @magentoConfigFixture default_store system/smtp/port 465
     * @magentoConfigFixture default_store system/smtp/auth none
     * @magentoConfigFixture fixture_second_store_store system/smtp/transport smtp
     * @magentoConfigFixture fixture_second_store_store system/smtp/host smtp-b.boutique.test
     * @magentoConfigFixture fixture_second_store_store system/smtp/port 587
     * @magentoConfigFixture fixture_second_store_store system/smtp/auth none
     */
    public function testEmailOfAStoreUsesTheSmtpServerOfThatStore(): void
    {
        $stream = $this->buildTransport($this->secondStoreId())->getTransport()->getStream();

        self::assertSame('smtp-b.boutique.test', $stream->getHost());
        self::assertSame(587, $stream->getPort());
    }

    /**
     * @magentoDataFixture Magento/Store/_files/second_store.php
     * @magentoConfigFixture default_store system/smtp/transport smtp
     * @magentoConfigFixture default_store system/smtp/host smtp-a.boutique.test
     * @magentoConfigFixture default_store system/smtp/port 465
     * @magentoConfigFixture default_store system/smtp/auth none
     * @magentoConfigFixture fixture_second_store_store system/smtp/transport smtp
     * @magentoConfigFixture fixture_second_store_store system/smtp/host smtp-b.boutique.test
     * @magentoConfigFixture fixture_second_store_store system/smtp/auth none
     */
    public function testEmailWithoutStoreKeepsTheNativeBehaviour(): void
    {
        self::assertSame('smtp-a.boutique.test', $this->buildTransport(0)->getTransport()->getStream()->getHost());
    }

    /**
     * @magentoDataFixture Magento/Store/_files/second_store.php
     * @magentoConfigFixture default_store system/smtp/disable 0
     * @magentoConfigFixture default_store system/smtp/transport smtp
     * @magentoConfigFixture default_store system/smtp/host 127.0.0.1
     * @magentoConfigFixture default_store system/smtp/port 9
     * @magentoConfigFixture default_store system/smtp/auth none
     * @magentoConfigFixture fixture_second_store_store system/smtp/transport smtp
     * @magentoConfigFixture fixture_second_store_store system/smtp/host 127.0.0.1
     * @magentoConfigFixture fixture_second_store_store system/smtp/port 9
     * @magentoConfigFixture fixture_second_store_store system/smtp/auth none
     * @magentoConfigFixture fixture_second_store_store system/smtp/disable 1
     */
    public function testDisableFlagIsReadForTheStoreOfTheEmail(): void
    {
        // Would throw a MailException (closed port) if the flag of the email store were ignored.
        $this->buildTransport($this->secondStoreId())->sendMessage();
        $this->addToAssertionCount(1);
    }

    /**
     * Control for the test above: same closed port, sending disabled for the active store only, so the email of
     * the second store is really attempted and fails.
     *
     * @magentoDataFixture Magento/Store/_files/second_store.php
     * @magentoConfigFixture default_store system/smtp/disable 1
     * @magentoConfigFixture fixture_second_store_store system/smtp/transport smtp
     * @magentoConfigFixture fixture_second_store_store system/smtp/host 127.0.0.1
     * @magentoConfigFixture fixture_second_store_store system/smtp/port 9
     * @magentoConfigFixture fixture_second_store_store system/smtp/auth none
     * @magentoConfigFixture fixture_second_store_store system/smtp/disable 0
     */
    public function testEnabledStoreIsSentEvenWhenTheActiveStoreIsDisabled(): void
    {
        $this->expectException(MailException::class);
        $this->buildTransport($this->secondStoreId())->sendMessage();
    }
}
