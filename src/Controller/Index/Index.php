<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\HtmlSitemap\Controller\Index;

use Infrangible\Core\Helper\Stores;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Magento\Theme\Block\Html\Breadcrumbs;

/**
 * Shows the sitemap page.
 */
class Index implements HttpGetActionInterface
{
    /**
     * @param PageFactory $pageFactory
     * @param Stores $storeHelper
     */
    public function __construct(protected PageFactory $pageFactory, protected Stores $storeHelper)
    {
    }

    /**
     * Creates the page with its title, description and breadcrumbs.
     *
     * @return Page
     */
    public function execute(): Page
    {
        $page = $this->pageFactory->create();

        $title = __('Sitemap')->render();

        $pageConfig = $page->getConfig();

        $pageConfig->getTitle()->set($title);
        $pageConfig->setDescription(__('Sitemap Tree: Categories - Products')->render());

        $breadcrumbs = $page->getLayout()->getBlock('breadcrumbs');

        if ($breadcrumbs instanceof Breadcrumbs) {
            $breadcrumbs->addCrumb(
                'home',
                [
                    'label' => __('Home'),
                    'title' => __('Go to Home Page'),
                    'link'  => $this->storeHelper->getWebUrl()
                ]
            );

            $breadcrumbs->addCrumb('sitemap', ['label' => $title, 'title' => $title]);
        }

        return $page;
    }
}
