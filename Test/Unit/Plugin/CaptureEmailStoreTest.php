<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Test\Unit\Plugin;

use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Mail\TransportInterface;
use Magento\Store\Model\StoreManagerInterface;
use Maxcode\StoreSmtp\Model\Config;
use Maxcode\StoreSmtp\Model\EmailStoreContext;
use Maxcode\StoreSmtp\Model\StoreIdResolver;
use Maxcode\StoreSmtp\Plugin\CaptureEmailStore;
use PHPUnit\Framework\TestCase;

class CaptureEmailStoreTest extends TestCase
{
    private EmailStoreContext $context;
    private CaptureEmailStore $plugin;
    private TransportBuilder $builder;

    protected function setUp(): void
    {
        $this->context = new EmailStoreContext();
        $this->plugin = $this->makePlugin(true);
        $this->builder = $this->createMock(TransportBuilder::class);
    }

    private function makePlugin(bool $enabled): CaptureEmailStore
    {
        $config = $this->createMock(Config::class);
        $config->method('isEnabled')->willReturn($enabled);

        return new CaptureEmailStore(
            $this->context,
            new StoreIdResolver($this->createMock(StoreManagerInterface::class)),
            $config
        );
    }

    public function testDisabledModuleNotesNoStore(): void
    {
        $plugin = $this->makePlugin(false);
        self::assertNull($plugin->beforeSetTemplateOptions($this->builder, ['area' => 'frontend', 'store' => 6]));
        self::assertNull($plugin->beforeSetFromByScope($this->builder, 'general', 6));

        $transport = $this->createMock(TransportInterface::class);
        $built = $plugin->aroundGetTransport($this->builder, function () use ($transport) {
            self::assertNull($this->context->getBuildingStoreId());
            return $transport;
        });

        self::assertSame($transport, $built);
        self::assertNull($this->context->getTransportStoreId($transport));
    }

    public function testTransportIsBuiltInsideTheTemplateStoreAndBoundToIt(): void
    {
        self::assertNull($this->plugin->beforeSetTemplateOptions($this->builder, ['area' => 'frontend', 'store' => 6]));

        $transport = $this->createMock(TransportInterface::class);
        $seenDuringBuild = null;
        $result = $this->plugin->aroundGetTransport($this->builder, function () use ($transport, &$seenDuringBuild) {
            $seenDuringBuild = $this->context->getBuildingStoreId();
            return $transport;
        });

        self::assertSame($transport, $result);
        self::assertSame(6, $seenDuringBuild);
        self::assertNull($this->context->getBuildingStoreId());
        self::assertSame(6, $this->context->getTransportStoreId($transport));
    }

    public function testSenderScopeIsUsedWhenNoTemplateStore(): void
    {
        self::assertNull($this->plugin->beforeSetFromByScope($this->builder, 'sales', '3'));
        $transport = $this->createMock(TransportInterface::class);
        $this->plugin->aroundGetTransport($this->builder, static fn () => $transport);

        self::assertSame(3, $this->context->getTransportStoreId($transport));
    }

    public function testNoStoreMeansNativeBehaviour(): void
    {
        $this->plugin->beforeSetTemplateOptions($this->builder, ['area' => 'adminhtml', 'store' => 0]);
        $this->plugin->beforeSetFromByScope($this->builder, 'general');
        $transport = $this->createMock(TransportInterface::class);
        $seenDuringBuild = 'not called';
        $this->plugin->aroundGetTransport($this->builder, function () use ($transport, &$seenDuringBuild) {
            $seenDuringBuild = $this->context->getBuildingStoreId();
            return $transport;
        });

        self::assertNull($seenDuringBuild);
        self::assertNull($this->context->getTransportStoreId($transport));
    }

    public function testReusedBuilderDoesNotLeakThePreviousStore(): void
    {
        $this->plugin->beforeSetTemplateOptions($this->builder, ['store' => 6]);
        $first = $this->createMock(TransportInterface::class);
        $this->plugin->aroundGetTransport($this->builder, static fn () => $first);

        $second = $this->createMock(TransportInterface::class);
        $this->plugin->aroundGetTransport($this->builder, static fn () => $second);

        self::assertSame(6, $this->context->getTransportStoreId($first));
        self::assertNull($this->context->getTransportStoreId($second));
    }

    public function testBuildStateIsRestoredWhenTheBuildFails(): void
    {
        $this->plugin->beforeSetTemplateOptions($this->builder, ['store' => 6]);

        try {
            $this->plugin->aroundGetTransport($this->builder, static function () {
                throw new \RuntimeException('template error');
            });
            self::fail('the exception must go through');
        } catch (\RuntimeException $e) {
            self::assertSame('template error', $e->getMessage());
        }

        self::assertNull($this->context->getBuildingStoreId());
    }

    public function testInvalidTemplateOptionsAreIgnored(): void
    {
        self::assertNull($this->plugin->beforeSetTemplateOptions($this->builder, null));
        self::assertNull($this->context->takeBuilderStore($this->builder));
    }
}
