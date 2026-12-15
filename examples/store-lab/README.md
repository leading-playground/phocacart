# Store Lab catalogue installer

[Phoca Cart 6.2.0](https://github.com/PhocaCz/PhocaCart/releases/tag/6.2.0) supplies the shop. The [official Joomla 6 Toys archive](https://github.com/PhocaCz/PhocaCart/releases/tag/6.0.0) by Jan Pavelka supplies the catalogue and images. Both packages are published by Phoca under the GNU GPL.

Phoca Install stages its data and normally waits for an administrator to select what to import. The third ZIP in the [Playground recipe](../../site/deploys/phocacart.json) performs the catalogue step during a clean CLI build. It verifies the Toys manifest, checks for empty catalogue tables, imports the products, categories, manufacturers and links, and copies their images. It drops placeholder links that point to absent sample products. The shipping and payment examples are excluded. The temporary Phoca Install component is removed after the import.

On Linux with Info-ZIP, run `bash build.sh` here to reproduce the ZIP and print its SHA-256. Commit the source and package together, then pin the package URL to that commit and put its checksum in the recipe. When changing the demo archive, review its manifest and table layout first. Verify the new snapshot in a fresh profile.
