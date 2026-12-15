<?php
/**
 * Prepare the official Phoca Cart Toys catalogue in a new Playground snapshot.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\Installer;
use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\Folder;

final class Files_StoreLabInstallerScript
{
    private const TABLES = ['categories', 'manufacturers', 'products', 'product_categories'];

    public function install(): bool
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        if (!Factory::getApplication()->isClient('cli')
            || (int) $db->setQuery('SELECT COUNT(*) FROM #__users')->loadResult() !== 1) {
            throw new RuntimeException('Store Lab runs only in a new single-user CLI build.');
        }

        $source = JPATH_ADMINISTRATOR . '/components/com_phocainstall';
        $manifest = $source . '/phocainstall.xml';
        $demoId = (int) $db->setQuery("SELECT extension_id FROM #__extensions WHERE type = 'component' AND element = 'com_phocainstall'")->loadResult();
        if (!$demoId || !is_file($manifest)
            || hash_file('sha256', $manifest) !== '51bfc4bd29b7a0407adb8d6fae494e897513e94457d73c89cd8fc073fac0e601') {
            throw new RuntimeException('Install the official Joomla 6 Toys demo package before Store Lab.');
        }

        // The Phoca Install ZIP stages the catalogue. Its normal web UI waits
        // for a second step. Import only the four catalogue tables here.
        $xml = simplexml_load_file($manifest, SimpleXMLElement::class, LIBXML_NONET);
        $statements = [];
        foreach ($db::splitSql((string) $xml->psql->psqlquery) as $sql) {
            if (preg_match('/^\s*INSERT INTO `#__phocacart_([a-z_]+)`/i', $sql, $matches)) {
                $statements[$matches[1]] = $sql;
            }
        }
        foreach (self::TABLES as $table) {
            if (!isset($statements[$table])
                || (int) $db->setQuery('SELECT COUNT(*) FROM #__phocacart_' . $table)->loadResult() !== 0) {
                throw new RuntimeException('Store Lab needs an empty Phoca Cart catalogue and its sample data for ' . $table . '.');
            }
        }

        foreach (self::TABLES as $table) {
            $db->setQuery($statements[$table])->execute();
        }

        // Toys v1 includes placeholder links for product IDs absent from the sample.
        $db->setQuery('DELETE FROM #__phocacart_product_categories WHERE product_id NOT IN (SELECT id FROM #__phocacart_products)')->execute();
        foreach (['brands', 'phocacartcategories', 'phocacartproducts'] as $folder) {
            if (!Folder::copy($source . '/installfiles/images/' . $folder, JPATH_ROOT . '/images/' . $folder, '', true)) {
                throw new RuntimeException('Cannot copy the Phoca Cart demo images for ' . $folder . '.');
            }
        }

        // Remove the interactive staging component, leaving Phoca Cart and its catalogue.
        $installer = new Installer();
        $installer->setDatabase($db);
        if (!$installer->uninstall('component', $demoId)) {
            throw new RuntimeException('Cannot remove the temporary Phoca Install component.');
        }
        return true;
    }
}
