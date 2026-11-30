<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Model;

use WeakMap;

/**
 * Remembers which store each email belongs to, from the moment its message is built until it is sent.
 *
 * Everything is keyed by object (WeakMap), never by a global "current email" value, so two emails built one
 * after the other, or a builder reused for several stores, can never mix up their stores. Entries disappear
 * with their objects, which keeps long-running processes (queue consumers, cron) clean.
 */
class EmailStoreContext
{
    public const SOURCE_TEMPLATE = 'template';
    public const SOURCE_SENDER = 'sender';

    /** @var WeakMap<object, array<string, int>> */
    private WeakMap $builderStores;

    /** @var WeakMap<object, int> */
    private WeakMap $transportStores;

    /**
     * Store of the transport currently being created (null outside of a build).
     */
    private ?int $buildingStoreId = null;

    public function __construct()
    {
        $this->builderStores = new WeakMap();
        $this->transportStores = new WeakMap();
    }

    /**
     * Records a store id given to a message builder (template options or sender scope).
     */
    public function setBuilderStore(object $builder, string $source, int $storeId): void
    {
        $stores = $this->builderStores[$builder] ?? [];
        $stores[$source] = $storeId;
        $this->builderStores[$builder] = $stores;
    }

    /**
     * Returns the store of the email being built by this builder and forgets it.
     *
     * The template store wins: it is the store the email is rendered for. The sender scope is the fallback.
     */
    public function takeBuilderStore(object $builder): ?int
    {
        $stores = $this->builderStores[$builder] ?? [];
        unset($this->builderStores[$builder]);

        return $stores[self::SOURCE_TEMPLATE] ?? $stores[self::SOURCE_SENDER] ?? null;
    }

    /**
     * Marks the start of a transport creation for a store; returns the previous value for endBuild().
     */
    public function beginBuild(?int $storeId): ?int
    {
        $previous = $this->buildingStoreId;
        $this->buildingStoreId = $storeId;

        return $previous;
    }

    public function endBuild(?int $previous): void
    {
        $this->buildingStoreId = $previous;
    }

    public function getBuildingStoreId(): ?int
    {
        return $this->buildingStoreId;
    }

    public function bindTransport(object $transport, int $storeId): void
    {
        $this->transportStores[$transport] = $storeId;
    }

    public function getTransportStoreId(object $transport): ?int
    {
        return $this->transportStores[$transport] ?? null;
    }
}
