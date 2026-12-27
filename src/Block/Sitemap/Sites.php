<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\HtmlSitemap\Block\Sitemap;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Cms;
use Infrangible\Core\Helper\Stores;
use Magento\Cms\Api\GetUtilityPageIdentifiersInterface;
use Magento\Cms\Model\Page;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Template;

/**
 * Shows the CMS pages.
 */
class Sites extends Template implements IdentityInterface
{
    /** @var Page[]|null */
    private ?array $pages = null;

    /**
     * @param Template\Context $context
     * @param Cms $cmsHelper
     * @param Stores $storeHelper
     * @param Variables $variables
     * @param GetUtilityPageIdentifiersInterface $utilityPageIdentifiers
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        protected Cms $cmsHelper,
        protected Stores $storeHelper,
        protected Variables $variables,
        protected GetUtilityPageIdentifiersInterface $utilityPageIdentifiers,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the active pages of the store view without the home page, the 404 page and the cookie page.
     *
     * @return Page[]
     */
    public function getPages(): array
    {
        try {
            return $this->pages ??= $this->loadPages();
        } catch (NoSuchEntityException $exception) {
            $this->_logger->error($exception);

            return [];
        }
    }

    /**
     * Returns the URL of the page.
     *
     * @param Page $page
     *
     * @return string
     */
    public function getPageUrl(Page $page): string
    {
        return $this->getUrl('', ['_direct' => $page->getIdentifier()]);
    }

    /**
     * Returns the cache tags of the pages, so that the cached sitemap is refreshed if one of them changes.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        $identities = [];

        foreach ($this->getPages() as $page) {
            array_push($identities, ...$page->getIdentities());
        }

        return $identities;
    }

    /**
     * Loads the pages.
     *
     * A page of the store view replaces a page of all store views with the same URL key.
     *
     * @return Page[]
     * @throws NoSuchEntityException
     */
    private function loadPages(): array
    {
        $store = $this->storeHelper->getStore();
        $storeId = $this->variables->intValue($store->getId());

        $collection = $this->cmsHelper->getCmsPageCollection();

        $collection->addStoreFilter($store);
        $collection->addFieldToFilter('is_active', 1);
        $collection->addOrder('page_id', 'ASC');

        $excluded = $this->getUtilityPageIdentifiers();
        $pages = [];

        foreach ($collection->getItems() as $page) {
            if (! $page instanceof Page) {
                continue;
            }

            $identifier = $this->variables->stringValueOrDefault($page->getIdentifier());

            if ($identifier === '' || in_array($identifier, $excluded, true)) {
                continue;
            }

            if (! isset($pages[$identifier]) || in_array($storeId, $this->getStoreIds($page), true)) {
                $pages[$identifier] = $page;
            }
        }

        return array_values($pages);
    }

    /**
     * Returns the URL keys of the home page, the 404 page and the cookie page.
     *
     * The configuration contains the ID of the page after the URL key if several pages have the same one.
     *
     * @return string[]
     */
    private function getUtilityPageIdentifiers(): array
    {
        return array_map(
            fn (mixed $identifier): string => explode('|', $this->variables->stringValueOrDefault($identifier))[0],
            $this->utilityPageIdentifiers->execute()
        );
    }

    /**
     * Returns the IDs of the store views of the page.
     *
     * @param Page $page
     *
     * @return int[]
     */
    private function getStoreIds(Page $page): array
    {
        $storeIds = $page->getData('store_id');

        return array_map($this->variables->intValue(...), is_array($storeIds) ? $storeIds : []);
    }
}
