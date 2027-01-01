# Infrangible HTML Sitemap

Adds a page to the store that lists the category tree with its products and the CMS pages, for shoppers and search
engines.

## Behavior

- The page has the address `/sitemap` in every store view. There is nothing to configure; add a link to it, for example
  in the footer.
- **Catalog** shows the active categories of the store in the order of the admin, each with the enabled products that
  are assigned to it and have their own page (all visibilities except "Not Visible Individually"). Categories below an
  inactive category are left out. Products that are out of stock are only listed if the shop shows them.
- **Pages** shows the active CMS pages of the store view without the home page, the 404 page and the cookie page that
  are selected in the configuration (Stores > Configuration > General > Web > Default Pages).
- The page is kept in the page cache. It is refreshed if a listed category or CMS page changes, and if products are
  assigned to a listed category, enabled or disabled. New CMS pages and new names of products appear when the cache
  expires (by default after a day) or is flushed.

All products are on one page, so it can become very long in large catalogs. For search engines it complements an XML
sitemap, but does not replace it.

## Extending the page

Other modules can add blocks to the containers `html_sitemap_catalog_additional`, `html_sitemap_sites_additional` and
`html_sitemap_additional` in the layout `infrangible_htmlsitemap_index_index`.

## Hyvä

Hyvä themes are supported without another module.

The styles are part of the styles of the theme, which have to be generated again after the installation:

```bash
bin/magento hyva:config:generate
cd app/design/frontend/<Vendor>/<theme>/web/tailwind && npm run build
```

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-html-sitemap
bin/magento module:enable Infrangible_HtmlSitemap
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible HTML Sitemap is licensed under the MIT License - see the LICENSE file for details.
