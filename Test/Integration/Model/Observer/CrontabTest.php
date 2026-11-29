<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Integration\Model\Observer;

use Magento\Framework\Event\ConfigInterface as EventConfig;
use Magento\Framework\Event\Observer as CoreObserver;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\NewRelic2\Model\Observer\Crontab;
use Yireo\NewRelic2\Model\Service\Agent;

/**
 * @magentoAppArea crontab
 */
class CrontabTest extends TestCase
{
    public function testObserverIsRegisteredForDefaultCronEvent(): void
    {
        $observers = Bootstrap::getObjectManager()->get(EventConfig::class)->getObservers('default');

        $this->assertArrayHasKey('yireo_newrelic2_crontab', $observers);
        $this->assertSame(Crontab::class, ltrim($observers['yireo_newrelic2_crontab']['instance'], '\\'));
    }

    /**
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     */
    public function testCronIsMarkedAsBackgroundJob(): void
    {
        $agent = $this->createMock(Agent::class);
        $agent->expects($this->once())->method('setBackgroundJob')->with(true);

        Bootstrap::getObjectManager()->create(Crontab::class, ['agent' => $agent])->execute(new CoreObserver());
    }

    /**
     * @magentoConfigFixture current_store newrelic2/settings/enabled 0
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     */
    public function testCronIsNotMarkedWhenDisabled(): void
    {
        $agent = $this->createMock(Agent::class);
        $agent->expects($this->never())->method('setBackgroundJob');

        Bootstrap::getObjectManager()->create(Crontab::class, ['agent' => $agent])->execute(new CoreObserver());
    }
}
