# Changelog

## 2.1.0

### Added

- Styles for Hyvä themes, which remove the indentation of lists and the size of headings.

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-foundation` 3.0 and `infrangible/m2-core` 5.0.
- Products are only listed in the categories they are assigned to. Before, parent categories with layered navigation
  (setting "Anchor") also listed the products of all their subcategories.
- The classes `level-<n>` of the lists now have the real depth of the category, see below.
- The heading "Sites" is now "Pages". Shops with an own translation of "Sites" have to adapt it.
- The block `Infrangible\HtmlSitemap\Block\Sitemap\Catalog` has no public methods `getParentId`, `setParentId`,
  `setLevel` and `createCategoriesBlock` anymore.

### Fixed

- The page had an error 500 if two store views had a CMS page with the same URL key. Each store view now lists its own
  page.
- Inactive categories were listed, although their pages are not found (404). They and the categories below them are left
  out now, like in the menu.
- The names of categories and products and the titles of CMS pages were not escaped, so HTML in them was executed.
- The home page, the 404 page and the cookie page are recognized by the configuration of the store view instead of the
  URL keys `home`, `no-route` and `enable-cookies`.
- The depth in the classes `level-<n>` was increased with every category that followed a subcategory.
- The element around the sitemap was not closed.
- `composer.json` did not require `infrangible/m2-core`, `fewedev/base` and the used Magento modules.

### Changed

- The catalog is loaded with a few queries instead of several ones for each category and product.
- The cached page is refreshed if a listed category or CMS page changes, and if products are assigned to a listed
  category, enabled or disabled.

### Added

- Translations into 24 languages and regions.
- Unit tests.
