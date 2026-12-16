<?php
/**
 * Prepare the Toys catalogue, gallery, downloads, café menu and map in a new snapshot.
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
        foreach ([
            'phocagallery', 'phocagallery_categories', 'phocadownload', 'phocadownload_categories',
            'phocamenu_config', 'phocamenu_group', 'phocamenu_item', 'phocamaps_map', 'phocamaps_marker',
        ] as $table) {
            if ((int) $db->setQuery('SELECT COUNT(*) FROM #__' . $table)->loadResult() !== 0) {
                throw new RuntimeException('Store Lab needs an empty ' . $table . ' table.');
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

        $products = $db->setQuery('SELECT id, title, alias, image, price FROM #__phocacart_products ORDER BY title')
            ->loadObjectList('alias');
        $this->gallery($db, $products);
        $this->downloads($db, $products);
        $this->lunchMenu($db);
        $this->map($db);

        // Remove only the interactive staging component.
        $installer = new Installer();
        $installer->setDatabase($db);
        if (!$installer->uninstall('component', $demoId)) {
            throw new RuntimeException('Cannot remove the temporary Phoca Install component.');
        }
        return true;
    }

    private function gallery(DatabaseInterface $db, array $products): void
    {
        $dest = JPATH_ROOT . '/images/phocagallery/toys';
        if (!Folder::create($dest . '/thumbs')) {
            throw new RuntimeException('Cannot create the toy gallery.');
        }
        $published = ['date' => Factory::getDate()->toSql(), 'published' => 1, 'approved' => 1, 'language' => '*'];
        $category = (object) ($published + [
            'title' => 'Toy showcase', 'alias' => 'toy-showcase', 'access' => 1,
            'description' => '<p>Explore one toy from each of the six shop categories.</p>',
        ]);
        $db->insertObject('#__phocagallery_categories', $category, 'id');

        // The official archive already includes all three Phoca thumbnail sizes.
        foreach (['luna', 'mia', 'ball', 'tux', 'robot', 'woody'] as $order => $alias) {
            $product = $products[$alias] ?? null;
            if (!$product || !preg_match('~^[A-Za-z]+/[a-z]+[.]webp$~D', $product->image)) {
                throw new RuntimeException('Missing or invalid toy image for ' . $alias . '.');
            }
            $src = JPATH_ROOT . '/images/phocacartproducts/' . dirname($product->image);
            $file = basename($product->image);
            foreach (['', 'thumbs/phoca_thumb_s_', 'thumbs/phoca_thumb_m_', 'thumbs/phoca_thumb_l_'] as $prefix) {
                if (!copy($src . '/' . $prefix . $file, $dest . '/' . $prefix . $file)) {
                    throw new RuntimeException('Cannot copy ' . $prefix . $file . ' to the gallery.');
                }
            }
            $image = (object) ($published + [
                'catid' => $category->id, 'pcproductid' => $product->id, 'title' => $product->title,
                'alias' => $alias, 'filename' => 'toys/' . $file, 'ordering' => $order + 1,
            ]);
            $db->insertObject('#__phocagallery', $image);
        }
    }

    private function downloads(DatabaseInterface $db, array $products): void
    {
        $dest = JPATH_ROOT . '/phocadownload/toys';
        if (!Folder::create($dest)) {
            throw new RuntimeException('Cannot create the toy downloads folder.');
        }
        $published = ['date' => Factory::getDate()->toSql(), 'published' => 1, 'access' => 1, 'language' => '*'];
        $category = (object) ($published + [
            'title' => 'Toy resources', 'alias' => 'toy-resources',
            'description' => '<p>Download the sample shop price list or print a wish list.</p>',
        ]);
        $db->insertObject('#__phocadownload_categories', $category, 'id');

        $prices = "Store Lab | Toy price list (EUR)\n\n";
        $wishes = "Store Lab | Toy wish list\n\nTick your favourites and note a quantity in the margin.\n\n";
        foreach ($products as $product) {
            $prices .= sprintf("%-24s %6.2f\n", $product->title, $product->price);
            $wishes .= '[ ] ' . $product->title . "\n";
        }
        foreach ([['Toy price list', 'price-list', $prices], ['Toy wish list', 'wish-list', $wishes]] as $order => [$title, $alias, $text]) {
            $file = $alias . '.txt';
            if (file_put_contents($dest . '/' . $file, $text) !== strlen($text)) {
                throw new RuntimeException('Cannot write ' . $file . '.');
            }
            $download = (object) ($published + [
                'catid' => $category->id, 'title' => $title, 'alias' => $alias, 'approved' => 1,
                'filename' => 'toys/' . $file, 'filesize' => strlen($text), 'ordering' => $order + 1,
                'publish_up' => $published['date'], 'publish_down' => '9999-12-31 23:59:59',
            ]);
            $db->insertObject('#__phocadownload', $download);
        }
    }

    private function lunchMenu(DatabaseInterface $db): void
    {
        // Restaurant Menu type 7 is the standing lunch menu, independent of the day of the week.
        $published = ['type' => 7, 'published' => 1, 'language' => '*'];
        $date = Factory::getDate()->toSql();
        $config = (object) ($published + [
            'title' => 'Courtyard Café', 'alias' => 'courtyard-cafe',
            'header' => '<h2>Courtyard Café</h2><p>Lunch at the toy shop · 11:30 to 15:00</p>',
            'footer' => '<p>Sample menu. Prices are in euros, as in the toy catalogue.</p>',
            'date' => $date, 'date_from' => $date, 'date_to' => $date,
        ]);
        $db->insertObject('#__phocamenu_config', $config);

        $sections = [
            'Lunch plates' => [
                ['Grilled chicken roll', 'Lemon chicken, avocado and tomato relish on a toasted roll.', '7.50'],
                ['Butternut bowl', 'Roasted squash, pearl millet, chickpeas and a lime dressing.', '6.80'],
                ['Beef potjie', 'Slow-cooked beef and vegetables with soft maize porridge.', '9.40'],
            ],
            'Little plates' => [
                ['Cheese toastie', 'Melted cheddar on brown bread with cucumber sticks.', '3.50'],
                ['Mini fish cakes', 'Two hake cakes with sweet potato wedges.', '4.80'],
            ],
            'Sweet treats and drinks' => [
                ['Milk tart', 'A slice of chilled custard tart dusted with cinnamon.', '2.90'],
                ['Iced rooibos', 'Cold-brewed rooibos with orange and mint.', '2.20'],
            ],
        ];
        $order = 0;
        foreach ($sections as $section => $dishes) {
            $group = (object) ($published + [
                'title' => $section, 'alias' => strtolower(str_replace(' ', '-', $section)), 'ordering' => ++$order,
            ]);
            $db->insertObject('#__phocamenu_group', $group, 'id');
            foreach ($dishes as $index => [$name, $description, $price]) {
                $item = (object) ($published + [
                    'catid' => $group->id, 'title' => $name, 'alias' => strtolower(str_replace(' ', '-', $name)),
                    'description' => $description, 'quantity' => '', 'price' => $price, 'price2' => '',
                    'ordering' => $index + 1,
                ]);
                $db->insertObject('#__phocamenu_item', $item);
            }
        }
    }

    private function map(DatabaseInterface $db): void
    {
        // The public map menu item points to ID 1. Phoca Maps uses OpenStreetMap by default.
        $published = ['published' => 1, 'access' => 1, 'language' => '*'];
        $map = (object) ($published + [
            'id' => 1, 'title' => 'Store Lab in Windhoek', 'alias' => 'store-lab-windhoek',
            'description' => '<p>Select a marker to explore the toy shop, café or collection point. All three locations are fictional.</p>',
            'latitude' => '-22.5676', 'longitude' => '17.0842', 'zoom' => 14,
            'width' => '100%', 'height' => '460px', 'zoomcontrol' => 1, 'autolocation' => 0,
        ]);
        $db->insertObject('#__phocamaps_map', $map);
        $stops = [
            ['Toy shop', 'toy-shop', '-22.5662', '17.0810', 'Try the toys and make a wish list.'],
            ['Courtyard Café', 'courtyard-cafe', '-22.5689', '17.0841', 'Stop for lunch or an iced rooibos.'],
            ['Collection point', 'collection-point', '-22.5666', '17.0873', 'Collect a gift from the sample shop.'],
        ];
        foreach ($stops as $index => [$name, $alias, $lat, $lng, $description]) {
            $marker = (object) ($published + [
                'catid' => $map->id, 'title' => $name, 'alias' => $alias, 'latitude' => $lat, 'longitude' => $lng,
                'description' => '<p>' . $description . ' Fictional demo location.</p>', 'ordering' => $index + 1,
            ]);
            $db->insertObject('#__phocamaps_marker', $marker);
        }
    }
}
