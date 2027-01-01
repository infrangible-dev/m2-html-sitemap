<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\HtmlSitemap\Observer;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Adds the styles of the module (view/frontend/tailwind) to the ones of Hyvä themes. Other shops have no such event.
 */
class HyvaConfigGenerateBefore implements ObserverInterface
{
    /**
     * @param ComponentRegistrar $componentRegistrar
     * @param DirectoryList $directoryList
     */
    public function __construct(
        protected ComponentRegistrar $componentRegistrar,
        protected DirectoryList $directoryList
    ) {
    }

    /**
     * Adds the directory of the module, relative to the one of Magento, to the configuration of Hyvä.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $config = $observer->getData('config');
        $path = $this->componentRegistrar->getPath(
            ComponentRegistrar::MODULE,
            'Infrangible_HtmlSitemap'
        );

        if (! $config instanceof DataObject || $path === null) {
            return;
        }

        $extensions = $config->getData('extensions');
        $extensions = is_array($extensions) ? $extensions : [];
        $extensions[] = ['src' => ltrim(str_replace($this->directoryList->getRoot(), '', $path), '/')];

        $config->setData('extensions', $extensions);
    }
}
