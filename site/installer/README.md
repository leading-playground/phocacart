# Store Lab installer

[Phoca Cart 6.2.0](https://github.com/PhocaCz/PhocaCart/releases/tag/6.2.0) supplies the shop. The [official Joomla 6 Toys archive](https://github.com/PhocaCz/PhocaCart/releases/tag/6.0.0) by Jan Pavelka supplies the catalogue and images. Both packages are published by Phoca under the GNU GPL.

In the [Playground recipe](../deploys/phocacart.json), install Phoca Cart and the Toys archive first. Add [Phoca Gallery 6.1.8](https://github.com/PhocaCz/PhocaGallery/releases/tag/6.1.8), [Phoca Download 6.1.8](https://github.com/PhocaCz/PhocaDownload/releases/tag/6.1.8), [Phoca Restaurant Menu 6.1.0](https://github.com/PhocaCz/PhocaRestaurantMenu/releases/tag/6.1.0) and [Phoca Maps 6.2.0](https://github.com/PhocaCz/PhocaMaps/releases/tag/6.2.0). Install Store Lab 1.2.0 last.

Store Lab runs in a fresh, single-user CLI build. It verifies the Toys manifest, checks for empty tables and imports the products, categories, manufacturers, product links and images. It skips placeholder links, payment and shipping methods. The temporary Phoca Install component is removed after import.

The **Toy showcase** gallery contains six product photos and their existing thumbnails, one toy from each shop category. The **Toy resources** download category offers a plain-text price list and printable wish list for all 36 toys. These files reflect the catalogue at build time.

The **Courtyard Café** lunch menu contains seven priced items in three groups. Use `index.php?option=com_phocamenu&view=lunchmenu` on the site. To edit the dishes, open **Components → Phoca Restaurant Menu → Lunch Menu** in Joomla.

The **Store Lab in Windhoek** map uses `index.php?option=com_phocamaps&view=map&id=1`. Select any of the three fictional locations to open its description. Edit them in **Components → Phoca Maps → Markers**. Phoca Maps uses OpenStreetMap by default. The map and markers live in the snapshot, but the background tiles require an internet connection and browser access to the tile server. No proxy or API key is configured.

On Linux with Info-ZIP, run `bash build.sh` here to reproduce the ZIP and print its SHA-256. Commit the source and package together, then pin the package URL to that commit and put its checksum in the recipe. When changing the demo archive, review its manifest and table layout first. Verify the new snapshot in a fresh profile.
