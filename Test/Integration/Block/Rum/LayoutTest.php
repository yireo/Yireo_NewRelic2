<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Integration\Block\Rum;

use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\NewRelic2\Block\Rum\Timing\Footer;
use Yireo\NewRelic2\Block\Rum\Timing\Header;

/**
 * @magentoAppArea frontend
 */
class LayoutTest extends TestCase
{
    public function testTimingBlocksArePartOfDefaultLayout(): void
    {
        $layout = $this->getLayout();

        $this->assertInstanceOf(Header::class, $layout->getBlock('newrelic-rum-timing-header'));
        $this->assertSame('head.additional', $layout->getParentName('newrelic-rum-timing-header'));
        $this->assertInstanceOf(Footer::class, $layout->getBlock('newrelic-rum-timing-footer'));
        $this->assertSame('newrelic-footer', $layout->getParentName('newrelic-rum-timing-footer'));
    }

    /**
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     * @magentoConfigFixture current_store newrelic2/settings/real_user_monitoring 0
     */
    public function testTimingBlocksAreEmptyWithoutRum(): void
    {
        $layout = $this->getLayout();

        $this->assertSame('', $layout->renderElement('newrelic-rum-timing-header'));
        $this->assertSame('', $layout->renderElement('newrelic-rum-timing-footer'));
    }

    private function getLayout(): LayoutInterface
    {
        $layout = Bootstrap::getObjectManager()->create(LayoutInterface::class);
        $layout->getUpdate()->addHandle('default')->load();
        $layout->generateXml();
        $layout->generateElements();

        return $layout;
    }
}
