<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Integration\Model\Plugin;

use Magento\Framework\View\Element\Text;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\NewRelic2\Test\Integration\RecordsAgentCalls;

class AbstractBlockTest extends TestCase
{
    use RecordsAgentCalls;

    protected function setUp(): void
    {
        $this->replaceAgent();
    }

    protected function tearDown(): void
    {
        $this->restoreAgent();
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     * @magentoConfigFixture current_store newrelic2/settings/track_blocks 1
     */
    public function testRenderedBlockIsTrackedInFrontend(): void
    {
        $this->assertSame('foo', $this->renderBlock());
        $this->assertSame(1, $this->getCustomParameters()['block::newrelic2_test_block'] ?? null);
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     * @magentoConfigFixture current_store newrelic2/settings/track_blocks 0
     */
    public function testRenderedBlockIsNotTrackedWithoutBlockTracking(): void
    {
        $this->assertSame('foo', $this->renderBlock());
        $this->assertArrayNotHasKey('block::newrelic2_test_block', $this->getCustomParameters());
    }

    /**
     * @magentoAppArea adminhtml
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     * @magentoConfigFixture current_store newrelic2/settings/track_blocks 1
     */
    public function testRenderedBlockIsNotTrackedInAdmin(): void
    {
        $this->assertSame('foo', $this->renderBlock());
        $this->assertArrayNotHasKey('block::newrelic2_test_block', $this->getCustomParameters());
    }

    private function renderBlock(): string
    {
        $layout = Bootstrap::getObjectManager()->create(LayoutInterface::class);
        $block = $layout->createBlock(Text::class, 'newrelic2_test_block');
        $block->setText('foo');

        return $block->toHtml();
    }
}
