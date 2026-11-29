<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Integration\Controller\Adminhtml;

use Magento\Framework\Event\ManagerInterface as EventManager;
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
     * @magentoConfigFixture default/newrelic2/settings/enabled 1
     * @magentoConfigFixture default/newrelic2/settings/fake_module 1
     */
    public function testFlushAllIsTracked(): void
    {
        $this->dispatch('backend/admin/cache/flushAll');

        $this->assertContains('Magento/Event/adminhtmlCacheFlushAll', $this->getCustomMetricNames());
        $this->assertSame([['adminhtml/cache/flushAll']], $this->getAgentCalls('setNameTransaction'));
    }

    /**
     * @magentoConfigFixture default/newrelic2/settings/enabled 1
     * @magentoConfigFixture default/newrelic2/settings/fake_module 1
     */
    public function testFlushSystemIsTracked(): void
    {
        $this->dispatch('backend/admin/cache/flushSystem');

        $this->assertContains('Magento/Event/adminhtmlCacheFlushSystem', $this->getCustomMetricNames());
    }

    /**
     * @magentoConfigFixture default/newrelic2/settings/enabled 1
     * @magentoConfigFixture default/newrelic2/settings/fake_module 1
     */
    public function testRefreshTypeIsTracked(): void
    {
        $this->_objectManager->get(EventManager::class)->dispatch('adminhtml_cache_refresh_type', ['type' => 'layout']);

        $this->assertContains('Magento/Event/adminhtmlCacheRefreshType:layout', $this->getCustomMetricNames());
    }

    /**
     * @magentoConfigFixture default/newrelic2/settings/enabled 0
     * @magentoConfigFixture default/newrelic2/settings/fake_module 1
     */
    public function testNothingIsTrackedWhenDisabled(): void
    {
        $this->dispatch('backend/admin/cache/flushAll');

        $this->assertSame([], $this->agentCalls);
    }
}
