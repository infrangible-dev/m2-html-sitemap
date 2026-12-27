<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\HtmlSitemap\Test\Unit\Block\Sitemap;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Cms;
use Infrangible\Core\Helper\Stores;
use Infrangible\HtmlSitemap\Block\Sitemap\Sites;
use Magento\Cms\Api\GetUtilityPageIdentifiersInterface;
use Magento\Cms\Model\Page;
use Magento\Cms\Model\ResourceModel\Page\Collection;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\Store;
use PHPUnit\Framework\TestCase;

/**
 * Tests the CMS pages of the sitemap.
 */
class SitesTest extends TestCase
{
    /**
     * The home page and the 404 page are left out, also if the configuration has the ID of the page.
     *
     * @return void
     */
    public function testUtilityPages(): void
    {
        $about = $this->createPage('about', [0]);

        $this->assertSame(
            [$about],
            $this->createBlock(
                [$this->createPage('start', [0]), $about, $this->createPage('missing', [0]), $this->createPage('', [0])]
            )->getPages()
        );
    }

    /**
     * A page of the store view replaces the one of all store views, regardless of their order.
     *
     * @return void
     */
    public function testPageOfTheStoreView(): void
    {
        $all = $this->createPage('faq', [0]);
        $own = $this->createPage('faq', [3, 1]);

        $this->assertSame([$own], $this->createBlock([$all, $own])->getPages());
        $this->assertSame([$own], $this->createBlock([$own, $all])->getPages());
    }

    /**
     * The sitemap has the cache tags of its pages.
     *
     * @return void
     */
    public function testIdentities(): void
    {
        $this->assertSame(
            ['cms_p_about', 'cms_p_faq'],
            $this->createBlock([$this->createPage('about', [0]), $this->createPage('faq', [0])])->getIdentities()
        );
    }

    /**
     * Creates the block for the store view 1.
     *
     * @param Page[] $pages
     *
     * @return Sites
     */
    private function createBlock(array $pages): Sites
    {
        $collection = $this->createStub(Collection::class);
        $collection->method('getItems')->willReturn($pages);

        $cmsHelper = $this->createStub(Cms::class);
        $cmsHelper->method('getCmsPageCollection')->willReturn($collection);

        $store = $this->createStub(Store::class);
        $store->method('getId')->willReturn('1');

        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStore')->willReturn($store);

        $identifiers = $this->createStub(GetUtilityPageIdentifiersInterface::class);
        $identifiers->method('execute')->willReturn(['start', 'missing|7', null]);

        return new Sites(
            $this->createStub(Context::class),
            $cmsHelper,
            $storeHelper,
            new Variables(),
            $identifiers,
            // otherwise the template block loads these helpers with the object manager
            ['jsonHelper' => null, 'directoryHelper' => null]
        );
    }

    /**
     * Creates a page.
     *
     * @param string $identifier
     * @param int[] $storeIds
     *
     * @return Page
     */
    private function createPage(string $identifier, array $storeIds): Page
    {
        $page = $this->createStub(Page::class);
        $page->method('getIdentifier')->willReturn($identifier);
        $page->method('getData')->willReturn(array_map(strval(...), $storeIds));
        $page->method('getIdentities')->willReturn(['cms_p_' . $identifier]);

        return $page;
    }
}
