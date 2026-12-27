<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\HtmlSitemap\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Category as CategoryHelper;
use Infrangible\Core\Helper\Product as ProductHelper;
use Infrangible\Core\Helper\Stores;
use Infrangible\HtmlSitemap\Model\Catalog;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Category\Collection as CategoryCollection;
use Magento\Catalog\Model\ResourceModel\Product\Collection as ProductCollection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\Store;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionException;

/**
 * Tests loading the categories and products of the sitemap.
 */
class CatalogTest extends TestCase
{
    /**
     * Categories are grouped by their parent; the ones below an inactive category (9) are not part of the tree.
     *
     * @return void
     * @throws LocalizedException
     * @throws ReflectionException
     */
    public function testCategories(): void
    {
        $catalog = $this->createCatalog([3 => 2, 4 => 3, 5 => 2, 10 => 9]);

        $this->assertSame([3, 5], array_keys($catalog->getCategories()));
        $this->assertSame([4], array_keys($catalog->getCategories(3)));
        $this->assertSame([], $catalog->getCategories(4));
        $this->assertSame([3, 4, 5], $catalog->getCategoryIds());
    }

    /**
     * Products are listed in the categories they are assigned to, in their order there and with their URL path.
     *
     * @return void
     * @throws LocalizedException
     * @throws ReflectionException
     */
    public function testProducts(): void
    {
        $catalog = $this->createCatalog(
            [3 => 2, 4 => 3],
            [7, 8],
            [
                ['category_id' => '3', 'product_id' => '8'],
                ['category_id' => '3', 'product_id' => '7'],
                ['category_id' => '4', 'product_id' => '7'],
                ['category_id' => '4', 'product_id' => '99']
            ]
        );

        $this->assertSame([8, 7], array_keys($catalog->getProducts(3)));
        $this->assertSame([7], array_keys($catalog->getProducts(4)));
        $this->assertSame([], $catalog->getProducts(5));
        $this->assertSame('product-7.html', $catalog->getProducts(4)[7]->getData('request_path'));
    }

    /**
     * Without categories no products are loaded.
     *
     * @return void
     * @throws LocalizedException
     * @throws ReflectionException
     */
    public function testWithoutCategories(): void
    {
        $this->assertSame([], $this->createCatalog([])->getProducts(3));
    }

    /**
     * Creates the model for a store with the root category 2.
     *
     * @param array<int, int> $parentIds IDs of the parent categories by the ID of the active category
     * @param int[] $productIds
     * @param array<int, array<string, string>> $assignments
     *
     * @return Catalog
     * @throws ReflectionException
     */
    private function createCatalog(array $parentIds, array $productIds = [], array $assignments = []): Catalog
    {
        $categories = [];

        foreach ($parentIds as $categoryId => $parentId) {
            $category = $this->createStub(Category::class);
            $category->method('getId')->willReturn((string)$categoryId);
            $category->method('getData')->willReturn((string)$parentId);

            $categories[] = $category;
        }

        $categoryCollection = $this->createStub(CategoryCollection::class);
        $categoryCollection->method('getItems')->willReturn($categories);

        $categoryHelper = $this->createStub(CategoryHelper::class);
        $categoryHelper->method('getCategoryCollection')->willReturn($categoryCollection);

        $select = $this->createStub(Select::class);
        $select->method('from')->willReturnSelf();

        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchAll')->willReturn($assignments);

        $products = [];
        $rewrites = [];

        foreach ($productIds as $productId) {
            $products[] = $this->createProduct($productId);
            $rewrites[] = $this->createRewrite($productId);
        }

        $productCollection = $this->createStub(ProductCollection::class);
        $productCollection->method('getItems')->willReturn($products);
        $productCollection->method('getConnection')->willReturn($connection);

        $productHelper = $this->createStub(ProductHelper::class);
        $productHelper->method('getProductCollection')->willReturn($productCollection);

        $store = $this->createStub(Store::class);
        $store->method('getId')->willReturn('1');
        $store->method('getRootCategoryId')->willReturn('2');

        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStore')->willReturn($store);
        $storeHelper->method('getStoreId')->willReturn(1);

        $urlFinder = $this->createStub(UrlFinderInterface::class);
        $urlFinder->method('findAllByData')->willReturn($rewrites);

        return new Catalog(
            $categoryHelper,
            $productHelper,
            $storeHelper,
            new Variables(),
            $this->createStub(Visibility::class),
            $urlFinder
        );
    }

    /**
     * Creates a product that keeps its data.
     *
     * @param int $productId
     *
     * @return Product
     * @throws ReflectionException
     */
    private function createProduct(int $productId): object
    {
        $product = (new ReflectionClass(Product::class))->newInstanceWithoutConstructor();

        $product->setIdFieldName('entity_id');
        $product->setData(['entity_id' => (string)$productId]);

        return $product;
    }

    /**
     * Creates the URL rewrite of the product.
     *
     * @param int $productId
     *
     * @return UrlRewrite
     */
    private function createRewrite(int $productId): UrlRewrite
    {
        $rewrite = $this->createStub(UrlRewrite::class);
        $rewrite->method('getEntityId')->willReturn((string)$productId);
        $rewrite->method('getRequestPath')->willReturn(sprintf('product-%d.html', $productId));

        return $rewrite;
    }
}
