<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Test\Unit\Model;

use Maxcode\StoreSmtp\Model\EmailStoreContext;
use PHPUnit\Framework\TestCase;

class EmailStoreContextTest extends TestCase
{
    public function testTemplateStoreWinsOverSenderScope(): void
    {
        $context = new EmailStoreContext();
        $builder = new \stdClass();
        $context->setBuilderStore($builder, EmailStoreContext::SOURCE_SENDER, 3);
        $context->setBuilderStore($builder, EmailStoreContext::SOURCE_TEMPLATE, 6);

        self::assertSame(6, $context->takeBuilderStore($builder));
    }

    public function testSenderScopeIsTheFallback(): void
    {
        $context = new EmailStoreContext();
        $builder = new \stdClass();
        $context->setBuilderStore($builder, EmailStoreContext::SOURCE_SENDER, 3);

        self::assertSame(3, $context->takeBuilderStore($builder));
    }

    public function testTakeForgetsTheBuilderStore(): void
    {
        $context = new EmailStoreContext();
        $builder = new \stdClass();
        $context->setBuilderStore($builder, EmailStoreContext::SOURCE_TEMPLATE, 6);
        $context->takeBuilderStore($builder);

        self::assertNull($context->takeBuilderStore($builder), 'a reused builder must not keep the previous store');
    }

    public function testBuildersDoNotShareTheirStore(): void
    {
        $context = new EmailStoreContext();
        $first = new \stdClass();
        $second = new \stdClass();
        $context->setBuilderStore($first, EmailStoreContext::SOURCE_TEMPLATE, 1);
        $context->setBuilderStore($second, EmailStoreContext::SOURCE_TEMPLATE, 2);

        self::assertSame(2, $context->takeBuilderStore($second));
        self::assertSame(1, $context->takeBuilderStore($first));
    }

    public function testBuildIsNestedAndRestored(): void
    {
        $context = new EmailStoreContext();
        self::assertNull($context->getBuildingStoreId());

        $outer = $context->beginBuild(6);
        $inner = $context->beginBuild(2);
        self::assertSame(2, $context->getBuildingStoreId());
        $context->endBuild($inner);
        self::assertSame(6, $context->getBuildingStoreId());
        $context->endBuild($outer);
        self::assertNull($context->getBuildingStoreId());
    }

    public function testTransportStoreIsBoundPerObject(): void
    {
        $context = new EmailStoreContext();
        $transportA = new \stdClass();
        $transportB = new \stdClass();
        $context->bindTransport($transportA, 6);

        self::assertSame(6, $context->getTransportStoreId($transportA));
        self::assertNull($context->getTransportStoreId($transportB));
    }
}
