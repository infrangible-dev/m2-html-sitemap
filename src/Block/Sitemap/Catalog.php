<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\HtmlSitemap\Block\Sitemap;

use FeWeDev\Base\Variables;
use Infrangible\HtmlSitemap\Model\Catalog as CatalogModel;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\Template;

/**
 * Shows the category tree with the products of each category.
 */
class Catalog extends Template implements IdentityInterface
{
    /** Name of the block that shows the categories of one level. */
    private const CATEGORY_BLOCK_NAME = 'html_sitemap_catalog_category';

    /** @var int|null ID of the category whose subcategories are shown, null for the root category of the store */
    private ?int $parentId = null;

    /** @var int depth in the category tree, starting with 0 */
    private int $level = 0;

    /**
     * @param Template\Context $context
     * @param CatalogModel $catalog
     * @param Variables $variables
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        protected CatalogModel $catalog,
        protected Variables $variables,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the depth in the category tree.
     *
     * @return int
     */
    public function getLevel(): int
    {
        return $this->level;
    }

    /**
     * Renders the subcategories of the category, by default of the root category of the store.
     *
     * @param int|null $parentId
     * @param int $level
     *
     * @return string
     */
    public function renderCategories(?int $parentId = null, int $level = 0): string
    {
        $block = $this->_layout->getBlock(self::CATEGORY_BLOCK_NAME);

        return $block instanceof self ? $block->renderLevel($parentId, $level) : '';
    }

    /**
     * Returns the categories to show.
     *
     * @return Category[]
     */
    public function getCategories(): array
    {
        try {
            return $this->catalog->getCategories($this->parentId);
        } catch (LocalizedException $exception) {
            $this->_logger->error($exception);

            return [];
        }
    }

    /**
     * Returns the products of the category.
     *
     * @param Category $category
     *
     * @return Product[]
     */
    public function getProducts(Category $category): array
    {
        try {
            return $this->catalog->getProducts($this->variables->intValue($category->getId()));
        } catch (LocalizedException $exception) {
            $this->_logger->error($exception);

            return [];
        }
    }

    /**
     * Returns the cache tags of the categories, so that the cached page is refreshed if one of them changes.
     *
     * The tags also cover products that are assigned, enabled or disabled, but not their names.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        $identities = [Category::CACHE_TAG];

        try {
            foreach ($this->catalog->getCategoryIds() as $categoryId) {
                $identities[] = sprintf('%s_%d', Product::CACHE_PRODUCT_CATEGORY_TAG, $categoryId);
            }
        } catch (LocalizedException $exception) {
            $this->_logger->error($exception);
        }

        return $identities;
    }

    /**
     * Renders one level. The same block renders all levels, so the values of the outer level are restored afterwards.
     *
     * @param int|null $parentId
     * @param int $level
     *
     * @return string
     */
    private function renderLevel(?int $parentId, int $level): string
    {
        $outerParentId = $this->parentId;
        $outerLevel = $this->level;

        $this->parentId = $parentId;
        $this->level = $level;

        try {
            return $this->toHtml();
        } finally {
            $this->parentId = $outerParentId;
            $this->level = $outerLevel;
        }
    }
}
