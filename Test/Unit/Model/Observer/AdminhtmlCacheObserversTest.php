<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Unit\Model\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer as CoreObserver;
use Magento\Framework\Event\ObserverInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\NewRelic2\Helper\Data;
use Yireo\NewRelic2\Model\Observer\AdminhtmlCacheFlushAll;
use Yireo\NewRelic2\Model\Observer\AdminhtmlCacheFlushSystem;
use Yireo\NewRelic2\Model\Observer\AdminhtmlCacheRefreshType;
use Yireo\NewRelic2\Model\Service\Agent;

class AdminhtmlCacheObserversTest extends TestCase
{
    #[DataProvider('getFlushObservers')]
    public function testFlushMetricIsAdded(string $observerClass, string $metric): void
    {
        $agent = $this->createMock(Agent::class);
        $agent->expects($this->once())->method('addCustomMetric')->with($metric, 1.0);

        $this->createObserver($observerClass, $agent, true)->execute(new CoreObserver(['event' => new Event()]));
    }

    #[DataProvider('getFlushObservers')]
    public function testNoMetricIsAddedWhenDisabled(string $observerClass): void
    {
        $agent = $this->createMock(Agent::class);
        $agent->expects($this->never())->method('addCustomMetric');

        $this->createObserver($observerClass, $agent, false)->execute(new CoreObserver(['event' => new Event()]));
    }

    public static function getFlushObservers(): array
    {
        return [
            [AdminhtmlCacheFlushAll::class, 'Magento/Event/adminhtmlCacheFlushAll'],
            [AdminhtmlCacheFlushSystem::class, 'Magento/Event/adminhtmlCacheFlushSystem'],
            [AdminhtmlCacheRefreshType::class, 'Magento/Event/adminhtmlCacheRefreshType:full_page'],
        ];
    }

    public function testRefreshTypeIsAddedToMetricName(): void
    {
        $agent = $this->createMock(Agent::class);
        $agent->expects($this->once())
            ->method('addCustomMetric')
            ->with('Magento/Event/adminhtmlCacheRefreshType:layout', 1.0);

        $observer = new CoreObserver(['event' => new Event(['type' => 'layout'])]);
        $this->createObserver(AdminhtmlCacheRefreshType::class, $agent, true)->execute($observer);
    }

    private function createObserver(string $observerClass, Agent $agent, bool $enabled): ObserverInterface
    {
        $helper = $this->createMock(Data::class);
        $helper->method('isEnabled')->willReturn($enabled);

        return new $observerClass($agent, $helper);
    }
}
