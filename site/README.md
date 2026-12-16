# Publish a branded Phoca Cart demo on GitHub Pages

[Open Store Lab](https://phocacart.leading.name/) · [Browse the example](https://github.com/leading-playground/phocacart/tree/main/site) · [Compare the Kunena tutorial](https://github.com/leading-playground/kunena/tree/main/site#readme)

A fresh visit opens the **Phoca Cart Control Panel**. The **Site** button takes you to a populated shop with a gallery, download library, café and map. GitHub Actions prepares the shop once per build so visitors can try it without running an installer.

![Phoca Cart Control Panel with the Playground toolbar](screenshots/admin.png)

## Try the shop in two minutes

1. Open [the demo](https://phocacart.leading.name/). The Joomla logo appears while the runtime loads. A fresh session opens the **Phoca Cart Control Panel**. Select **Products** to see prices, images and stock.
2. Select the **Site** globe in the Playground toolbar. Open a product, choose **Add to Cart** and follow **Shopping cart**. Use sample data only. The demo leaves out payment and shipping methods.
3. Open **Gallery → Toy showcase** to see six product photos. Under **Downloads → Toy resources**, try the price list and wish list. Choose **Lunch menu** to see the café and **Find us** for a map of the three fictional locations.
4. Use **Admin** to return to Joomla administration. To discard your changes, select **Reset site** beside **Admin** and confirm. This replaces the files and database for your local demo and reopens the control panel. Other visitors keep their own copies.

## 1. Create your fork

1. Sign in to GitHub and [fork JoomEngine Playground](https://github.com/joomengine/playground/fork). Choose the owner, name the fork `phocacart-demo` and keep `main` as the default branch. You can work directly on `main`.
2. In **Settings → Pages → Build and deployment**, choose **GitHub Actions** as the source.
3. For a custom domain, complete the domain and HTTPS steps in section 6 before enabling Actions. If your organisation supplies the publishing variable, check its value before enabling any workflow.
4. Under **Settings → Secrets and variables → Actions → Variables**, add a repository variable named `PLAYGROUND_FORK_PAGES` with value `true`. An organization variable already available to this fork also works. Use `manual` if you want to publish only on demand.
5. Once the address is ready, open **Actions** and enable **Publish fork playground**. The optional maintenance workflows are described below.

## 2. Copy the six site files

The six files are the runnable example. This folder also contains the guide, screenshots and installer source. The recipe already points to an immutable installer ZIP. Leave the root README and upstream documentation unchanged.

Install Git and curl if needed. In your fork, select **Code → HTTPS** and copy the URL. Run these commands in Bash or Git Bash from a directory where you keep projects. They assume a fresh clone.

```bash
read -r -p "Paste your fork's HTTPS clone URL and press Enter: " fork_url
git clone "$fork_url" phocacart-demo
cd phocacart-demo
mkdir -p site/assets site/deploys
source_url=https://raw.githubusercontent.com/leading-playground/phocacart/main/site
for file in playground.json theme.css assets/logo.png assets/joomla-loader.svg \
            deploys/catalog.json deploys/phocacart.json; do
  curl -fsSL "$source_url/$file" -o "site/$file" || break
done
find site -type f | sort
```

Check that all six runtime files match the [example directory](./). Then make these changes in a text editor.

| File | What to change |
| --- | --- |
| [site/playground.json](./playground.json) | Delete the entire `publicUrl` line so Pages supplies your address. Set `brand.name`, `brand.title`, `brand.description`, `brand.productLabel` and the company, credit and URL in `brand.footer`. |
| [site/assets/logo.png](./assets/logo.png) | Replace the Phoca Cart icon with your own PNG. The header and favicon share it. |
| [site/theme.css](./theme.css) | Change the 44 px image width for a wider logo. The stylesheet displays Joomla’s [animated SVG](./assets/joomla-loader.svg) during startup and a static logo for reduced motion. |
| [site/deploys/phocacart.json](./deploys/phocacart.json) | Change `configuration.siteName`, `configuration.template.params.siteTitle` and `siteDescription` to suit your shop. |

The profile sets `features.launchMedia` to `false` to hide the rocket. The `editor` and `database` switches hide the code editor and database viewer. Joomla still uses MariaDB. Leave `header`, `lifecycle` and `autoLaunch` enabled by omitting those keys. See the [full switch list](../docs/fork-playground.md#configure-the-visitor-interface).

## 3. Skip the countdown and put Reset beside Admin

Keep the upstream publishing workflow unchanged. In [site/playground.json](./playground.json), use the existing `defaults` object. This example keeps PHP 8.4.

```json
{
  "defaults": {
    "phpVersion": "8.4",
    "immediate": true,
    "toolbarReset": true
  }
}
```

With automatic launch enabled, `immediate` skips the countdown. The first visit still downloads the runtime. Append `?start=0` to inspect the launch screen or `?immediate=0` to restore the countdown for one visit.

`toolbarReset` places **Reset site** beside **Admin**. Keep `header`, `navigation` and `lifecycle` enabled for that control. Reset asks for confirmation before replacing the visitor’s local files and database.

## 4. Set the opening page and shop menu

[The catalogue](./deploys/catalog.json) chooses `phocacart` for Joomla 6. In the [recipe](./deploys/phocacart.json), keep `prebuild` set to `true`. Under `configuration`, two settings control what people see.

- `initialPath` opens `/administrator/index.php?option=com_phocacart&view=phocacartcp` on a fresh launch.
- `menus` makes **Shop** the Joomla home page with `component: com_phocacart`, `view: items` and `home: true`. The other entries link to **Categories**, **Shopping cart**, **Gallery** and **Downloads**. The two library links use the respective component’s `categories` view. **Lunch menu** opens the `lunchmenu` view of `com_phocamenu`. **Find us** opens the `map` view of `com_phocamaps` with `query.id` set to 1.

Leave the seven packages in `configuration.extensions` in this order. The versions below describe the original demo. The recipe lists the current downloads.

1. [Phoca Cart 6.2.0](https://github.com/PhocaCz/PhocaCart/releases/tag/6.2.0) installs the shop.
2. [Phoca’s Joomla 6 Toys package](https://github.com/PhocaCz/PhocaCart/releases/tag/6.0.0) stages the sample data and images.
3. [Phoca Gallery 6.1.8](https://github.com/PhocaCz/PhocaGallery/releases/tag/6.1.8) provides the showcase.
4. [Phoca Download 6.1.8](https://github.com/PhocaCz/PhocaDownload/releases/tag/6.1.8) provides the file library.
5. [Phoca Restaurant Menu Lite 6.1.0](https://github.com/PhocaCz/PhocaRestaurantMenu/releases/tag/6.1.0) displays the lunch menu.
6. [Phoca Maps 6.2.0](https://github.com/PhocaCz/PhocaMaps/releases/tag/6.2.0) provides the map.
7. The [Store Lab installer](installer/) imports the catalogue during the build and removes the temporary Phoca Install component. It also creates the photo album and two text files from the product data, adds seven café items and creates three map markers. It skips the sample payment and shipping methods.

Each entry already contains its download URL and SHA-256 checksum. The build verifies that the prepared site can reopen before it publishes.

## 5. Publish the demo and test the cart

From the root of your fork, review the site files and push them to your fork.

```bash
git remote -v
git add site
git diff --cached --stat
git commit -m "Launch the Phoca Cart demo"
git push origin main
```

Open **Actions → Publish fork playground**. With `true`, the push starts a run. For manual publishing, click **Run workflow**, select `main` and click **Run workflow** again. Wait for **compose** and **deploy** to succeed, then select **Settings → Pages → Visit site**.

Open **Products** in the control panel. Look for **Ace** and **Alina**. Select **Site** in the top toolbar to open the shop. The sample includes 36 products, six categories and six manufacturers.

![The Shop home page with images and prices from the Toys catalogue](screenshots/shop.png)

Open **Luna**, choose **Add to Cart** and select **Shopping cart**. Check that one Luna costs €16.00. Use only sample data.

![The shopping cart with a sample toy](screenshots/cart.png)

Open **Gallery → Toy showcase**. Each of the six photos represents a different shop category.

![Product photos in Phoca Gallery](screenshots/gallery.png)

Open **Downloads → Toy resources** for the generated price list and printable wish list.

![Toy resources in Phoca Download](screenshots/downloads.png)

Open **Lunch menu**. Look for the grilled chicken roll, butternut bowl and iced rooibos.

![Courtyard Café lunch menu](screenshots/lunch.png)

**Find us** shows three fictional locations in Windhoek. Select a marker to see its description. The map uses OpenStreetMap tiles, which need an internet connection.

Choose **Admin** to return to Joomla administration. Select **Reset site** beside **Admin**. Choose **Cancel** to keep your work or confirm **Reset site** to replace this local demo’s files and database. After a reset, the control panel reopens and the cart is empty. You can use the same control to load the latest published demo when the browser resumes an older saved copy.

## 6. Connect an optional custom domain

The default GitHub Pages URL works on its own. For a custom subdomain, [verify ownership](https://docs.github.com/en/pages/configuring-a-custom-domain-for-your-github-pages-site/verifying-your-custom-domain-for-github-pages) and save your hostname under **Settings → Pages → Custom domain**. At your DNS provider, point a CNAME for the subdomain to your owner’s GitHub Pages hostname.

For [phocacart.leading.name](https://phocacart.leading.name/), the record name is `phocacart` in the `leading.name` zone and the target is `leading-playground.github.io`. Use your own domain and owner hostname. Omit the protocol and repository path from the CNAME target.

When GitHub issues the certificate, turn on **Enforce HTTPS** and run the workflow again. The final publication check requires an HTTPS URL. See [GitHub’s domain guide](https://docs.github.com/en/pages/configuring-a-custom-domain-for-your-github-pages-site/managing-a-custom-domain-for-your-github-pages-site).

## Keep the engine current

With `PLAYGROUND_FORK_PAGES=true`, [the workflow](../.github/workflows/fork-pages.yml) checks the official build every four hours. It verifies the published engine and uses matching build tools to apply your site files. Compare `upstreamEngine.buildId` in the [Store Lab manifest](https://phocacart.leading.name/assets/manifest.json) with `id` in the [official build](https://playground.joomengine.org/build.json).

To opt in alongside the six runtime files, copy [site/updates.json](updates.json) and [site/acceptance.json](acceptance.json). With `PLAYGROUND_FORK_PAGES=true`, enable **Refresh fork extensions** and **Sync fork with Playground** once those upstream workflows reach your fork.

The validated baseline is in [packages/](packages/). Builds check the SHA-256 of each archived ZIP and reuse matching demo ZIPs in `site/installer/`. Refresh runs check GitHub releases for Cart, Gallery, Download, Restaurant Menu and Maps daily for stable updates. The Toys data and Store Lab helper stay pinned. A temporary checkout must restore the demo, show **Phoca Cart Control Panel** in Admin and **Shopping cart** on Site, then return to Admin after Reset. Only passing changes reach `main` and trigger publication. A failed candidate leaves the working version in place.

With `"sync": true`, the fork checks upstream `main` every four hours and preserves `site/`. Set `PLAYGROUND_FORK_SYNC=false` to stop scheduled merges. For workflow changes, sync manually or supply the `PLAYGROUND_SYNC_TOKEN` secret with Contents and Workflows write access.

[Return to Store Lab](../) · [Troubleshooting](../docs/fork-playground.md#verify-and-troubleshoot-a-fork) · [Try the Kunena forum](https://kunena.leading.name/)
