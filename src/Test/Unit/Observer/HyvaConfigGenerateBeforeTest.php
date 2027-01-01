<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\HtmlSitemap\Test\Unit\Observer;

use Infrangible\HtmlSitemap\Observer\HyvaConfigGenerateBefore;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;

/**
 * Tests the registration of the styles at Hyvä.
 */
class HyvaConfigGenerateBeforeTest extends TestCase
{
    /**
     * The module follows the ones that are already in the list.
     *
     * @return void
     */
    public function testAddsModule(): void
    {
        $componentRegistrar = $this->createStub(ComponentRegistrar::class);
        $componentRegistrar->method('getPath')->willReturn('/shop/vendor/infrangible/m2-html-sitemap/src');

        $config = new DataObject(['extensions' => [['src' => 'vendor/other']]]);

        (new HyvaConfigGenerateBefore($componentRegistrar, new DirectoryList('/shop')))->execute(
            new Observer(['config' => $config])
        );

        $this->assertSame(
            [['src' => 'vendor/other'], ['src' => 'vendor/infrangible/m2-html-sitemap/src']],
            $config->getData('extensions')
        );
    }
}
