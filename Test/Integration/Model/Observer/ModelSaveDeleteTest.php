<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Integration\Model\Observer;

use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Customer\Model\Group;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\NewRelic2\Test\Integration\RecordsAgentCalls;

/**
 * @magentoDbIsolation enabled
 */
class ModelSaveDeleteTest extends TestCase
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
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     * @magentoConfigFixture current_store newrelic2/settings/track_models 1
     */
    public function testSaveAndDeleteAreTracked(): void
    {
        $this->saveAndDeleteGroup();

        $metrics = $this->getCustomMetricNames();
        $this->assertNotEmpty(preg_grep('/^' . preg_quote(Group::class, '/') . '(\\\\Interceptor)?::save$/', $metrics));
        $this->assertNotEmpty(preg_grep('/^' . preg_quote(Group::class, '/') . '(\\\\Interceptor)?::delete$/', $metrics));
    }

    /**
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     * @magentoConfigFixture current_store newrelic2/settings/track_models 0
     */
    public function testNothingIsTrackedWithoutModelTracking(): void
    {
        $this->saveAndDeleteGroup();

        $this->assertSame([], $this->getCustomMetricNames());
    }

    private function saveAndDeleteGroup(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $group = $objectManager->get(GroupInterfaceFactory::class)->create();
        $group->setCode('newrelic2-test-' . uniqid());
        $group->setTaxClassId(3);

        $repository = $objectManager->get(GroupRepositoryInterface::class);
        $group = $repository->save($group);
        $repository->deleteById((int)$group->getId());
    }
}
