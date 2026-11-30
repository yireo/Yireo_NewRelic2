<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Integration\Controller\Adminhtml;

use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\PageCache\Model\Cache\Type as PageCacheType;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Yireo\NewRelic2\Test\Integration\RecordsAgentCalls;

/**
 * @magentoAppArea adminhtml
 */
class CacheFlushTest extends AbstractBackendController
{
    use RecordsAgentCalls;

    protected function setUp(): void
    {
        parent::setUp();
        $this->replaceAgent();
    }

    protected function tearDown(): void
    {
        $this->restoreAgent();
        parent::tearDown();
    }

    /**
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     */
    public function testFlushAllIsTracked(): void
    {
        $this->dispatch('backend/admin/cache/flushAll');

        $this->assertContains('Magento/Event/adminhtmlCacheFlushAll', $this->getCustomMetricNames());
        $this->assertSame([['adminhtml/cache/flushAll']], $this->getAgentCalls('setNameTransaction'));
    }

    /**
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     */
    public function testFlushSystemIsTracked(): void
    {
        $this->dispatch('backend/admin/cache/flushSystem');

        $this->assertContains('Magento/Event/adminhtmlCacheFlushSystem', $this->getCustomMetricNames());
    }

    /**
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     */
    public function testRefreshTypeIsTracked(): void
    {
        $this->_objectManager->get(EventManager::class)->dispatch('adminhtml_cache_refresh_type', ['type' => 'layout']);

        $this->assertContains('Magento/Event/adminhtmlCacheRefreshType:layout', $this->getCustomMetricNames());
    }

    /**
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     */
    public function testFullPageCacheCleanIsTracked(): void
    {
        $this->_objectManager->get(PageCacheType::class)->clean();

        $this->assertContains('Magento/Event/adminhtmlCacheRefreshType:full_page', $this->getCustomMetricNames());
    }

    /**
     * @magentoConfigFixture current_store newrelic2/settings/enabled 0
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     */
    public function testNothingIsTrackedWhenDisabled(): void
    {
        $this->dispatch('backend/admin/cache/flushAll');

        $this->assertSame([], $this->agentCalls);
    }
}
