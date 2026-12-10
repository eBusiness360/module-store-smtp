<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_StoreSmtp
 */
declare(strict_types=1);

namespace Maxcode\StoreSmtp\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Maxcode\StoreSmtp\Model\Config;

/**
 * The module now starts disabled. Shops that already rely on it keep it on.
 *
 * Before 1.1.0 the module had no switch and no data patch, so an existing install is recognised by what it was
 * used for: SMTP settings saved for a website or a store view. Without such settings the module changed nothing,
 * and it stays off. A value already saved for the switch is never replaced.
 */
class KeepModuleEnabledOnUpgrade implements DataPatchInterface
{
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup
    ) {
    }

    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('core_config_data');

        $saved = $connection->fetchOne(
            $connection->select()->from($table, ['config_id'])->where('path = ?', Config::XML_PATH_ENABLED)->limit(1)
        );
        if ($saved) {
            return $this;
        }

        $scoped = $connection->fetchOne(
            $connection->select()
                ->from($table, ['config_id'])
                ->where('path LIKE ?', 'system/smtp/%')
                ->where('scope IN (?)', ['websites', 'stores'])
                ->limit(1)
        );
        if ($scoped) {
            $connection->insert($table, [
                'scope' => 'default',
                'scope_id' => 0,
                'path' => Config::XML_PATH_ENABLED,
                'value' => '1',
            ]);
        }

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
