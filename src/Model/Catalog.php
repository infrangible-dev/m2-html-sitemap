<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\HtmlSitemap\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Category as CategoryHelper;
use Infrangible\Core\Helper\Product as ProductHelper;
use Infrangible\Core\Helper\Stores;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Framework\Exception\LocalizedException;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;

/**
 * Loads the categories and products of the sitemap, each with a few queries for the whole catalog.
 */
class Catalog
{
    /** Number of products whose URLs are loaded with one query. */
    private const URL_BATCH_SIZE = 1000;

    /** @var array<int, array<int, Category>>|null active categories by the ID of their parent category */
    private ?array $categories = null;

    /** @var array<int, array<int, Product>>|null visible products by the ID of their category */
    private ?array $products = null;

    /**
     * @param CategoryHelper $categoryHelper
     * @param ProductHelper $productHelper
     * @param Stores $storeHelper
     * @param Variables $variables
     * @param Visibility $visibility
     * @param UrlFinderInterface $urlFinder
     */
    public function __construct(
        protected CategoryHelper $categoryHelper,
        protected ProductHelper $productHelper,
        protected Stores $storeHelper,
        protected Variables $variables,
        protected Visibility $visibility,
        protected UrlFinderInterface $urlFinder
    ) {
    }

    /**
     * Returns the active categories below the parent category, by default below the root category of the store.
     *
     * @param int|null $parentId
     *
     * @return Category[]
     * @throws LocalizedException
     */
    public function getCategories(?int $parentId = null): array
    {
        $rootCategoryId = $this->variables->intValue($this->storeHelper->getStore()->getRootCategoryId());

        $this->categories ??= $this->loadCategories();

        return $this->categories[$parentId ?? $rootCategoryId] ?? [];
    }

    /**
     * Returns the visible products that are assigned to the category.
     *
     * @param int $categoryId
     *
     * @return Product[]
     * @throws LocalizedException
     */
    public function getProducts(int $categoryId): array
    {
        $this->products ??= $this->loadProducts();

        return $this->products[$categoryId] ?? [];
    }

    /**
     * Returns the IDs of all categories in the sitemap, without the ones below an inactive category.
     *
     * @param int|null $parentId
     *
     * @return int[]
     * @throws LocalizedException
     */
    public function getCategoryIds(?int $parentId = null): array
    {
        $categoryIds = [];

        foreach (array_keys($this->getCategories($parentId)) as $categoryId) {
            $categoryIds[] = $categoryId;

            array_push($categoryIds, ...$this->getCategoryIds($categoryId));
        }

        return $categoryIds;
    }

    /**
     * Loads all active categories below the root category of the store.
     *
     * @return array<int, array<int, Category>>
     * @throws LocalizedException
     */
    private function loadCategories(): array
    {
        $store = $this->storeHelper->getStore();

        $collection = $this->categoryHelper->getCategoryCollection();

        $collection->setStoreId($this->variables->intValue($store->getId()));
        $collection->addNameToResult();
        $collection->addIsActiveFilter();
        $collection->addUrlRewriteToResult();
        $collection->addPathsFilter(
            sprintf('%d/%d/', Category::TREE_ROOT_ID, $this->variables->intValue($store->getRootCategoryId()))
        );
        $collection->addOrder('position', 'ASC');
        $collection->addOrder('entity_id', 'ASC');

        $categories = [];

        foreach ($collection->getItems() as $category) {
            if ($category instanceof Category) {
                $parentId = $this->variables->intValue($category->getData('parent_id'));

                $categories[$parentId][$this->variables->intValue($category->getId())] = $category;
            }
        }

        return $categories;
    }

    /**
     * Loads the enabled products with an own page that are assigned to the categories of the sitemap.
     *
     * @return array<int, array<int, Product>>
     * @throws LocalizedException
     */
    private function loadProducts(): array
    {
        $categoryIds = $this->getCategoryIds();

        if ($categoryIds === []) {
            return [];
        }

        $storeId = $this->storeHelper->getStoreId();

        $collection = $this->productHelper->getProductCollection();

        $collection->setStoreId($storeId);
        $collection->addStoreFilter($storeId);
        $collection->addAttributeToSelect(['name', 'url_key']);
        $collection->addAttributeToFilter('status', ['eq' => Status::STATUS_ENABLED]);
        $collection->setVisibility($this->visibility->getVisibleInSiteIds());

        $products = [];

        foreach ($collection->getItems() as $product) {
            if ($product instanceof Product) {
                $products[$this->variables->intValue($product->getId())] = $product;
            }
        }

        $this->addRequestPaths($products, $storeId);

        $connection = $collection->getConnection();

        $select = $connection->select()->from(
            $collection->getTable('catalog_category_product'),
            ['category_id', 'product_id']
        );

        $select->where('category_id IN (?)', $categoryIds);
        $select->order(['position ASC', 'product_id ASC']);

        $categoryProducts = [];

        foreach ($connection->fetchAll($select) as $row) {
            $productId = $this->variables->intValue($row['product_id']);

            if (isset($products[$productId])) {
                $categoryProducts[$this->variables->intValue($row['category_id'])][$productId] = $products[$productId];
            }
        }

        return $categoryProducts;
    }

    /**
     * Sets the paths of the product pages, otherwise each product would load its path with an own query.
     *
     * @param Product[] $products
     * @phpstan-param array<int, Product> $products
     * @param int $storeId
     *
     * @return void
     */
    private function addRequestPaths(array $products, int $storeId): void
    {
        foreach (array_chunk($products, self::URL_BATCH_SIZE, true) as $batch) {
            $rewrites = $this->urlFinder->findAllByData(
                [
                    UrlRewrite::ENTITY_TYPE   => 'product',
                    UrlRewrite::ENTITY_ID     => array_keys($batch),
                    UrlRewrite::STORE_ID      => $storeId,
                    UrlRewrite::REDIRECT_TYPE => 0
                ]
            );

            foreach ($rewrites as $rewrite) {
                $product = $batch[$this->variables->intValue($rewrite->getEntityId())] ?? null;

                $product?->setData('request_path', $rewrite->getRequestPath());
            }
        }
    }
}
