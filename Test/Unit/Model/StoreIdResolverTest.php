<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Test\Unit\Model;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Maxcode\StoreSmtp\Model\StoreIdResolver;
use PHPUnit\Framework\TestCase;

class StoreIdResolverTest extends TestCase
{
    public function testIntegerAndNumericString(): void
    {
        $resolver = new StoreIdResolver($this->createMock(StoreManagerInterface::class));

        self::assertSame(6, $resolver->resolve(6));
        self::assertSame(6, $resolver->resolve('6'));
    }

    public function testStoreObject(): void
    {
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn('4');
        $resolver = new StoreIdResolver($this->createMock(StoreManagerInterface::class));

        self::assertSame(4, $resolver->resolve($store));
    }

    public function testStoreCode(): void
    {
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(2);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->with('second_view')->willReturn($store);

        self::assertSame(2, (new StoreIdResolver($storeManager))->resolve('second_view'));
    }

    public function testUnknownStoreCodeGivesNull(): void
    {
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willThrowException(new NoSuchEntityException());

        self::assertNull((new StoreIdResolver($storeManager))->resolve('missing'));
    }

    public function testAdminAndEmptyValuesKeepTheNativeBehaviour(): void
    {
        $resolver = new StoreIdResolver($this->createMock(StoreManagerInterface::class));

        self::assertNull($resolver->resolve(0));
        self::assertNull($resolver->resolve('0'));
        self::assertNull($resolver->resolve(null));
        self::assertNull($resolver->resolve(''));
        self::assertNull($resolver->resolve(['store' => 6]));
        self::assertNull($resolver->resolve(-1));
    }
}
