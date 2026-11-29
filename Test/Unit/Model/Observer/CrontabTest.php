<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Unit\Model\Observer;

use Magento\Framework\Event\Observer as CoreObserver;
use PHPUnit\Framework\TestCase;
use Yireo\NewRelic2\Helper\Data;
use Yireo\NewRelic2\Model\Observer\Crontab;
use Yireo\NewRelic2\Model\Service\Agent;

class CrontabTest extends TestCase
{
    public function testCronIsMarkedAsBackgroundJob(): void
    {
        $agent = $this->createMock(Agent::class);
        $agent->expects($this->once())->method('setBackgroundJob')->with(true);

        (new Crontab($agent, $this->getHelper(true)))->execute(new CoreObserver());
    }

    public function testNothingHappensWhenModuleIsDisabled(): void
    {
        $agent = $this->createMock(Agent::class);
        $agent->expects($this->never())->method('setBackgroundJob');

        (new Crontab($agent, $this->getHelper(false)))->execute(new CoreObserver());
    }

    private function getHelper(bool $enabled): Data
    {
        $helper = $this->createMock(Data::class);
        $helper->method('isEnabled')->willReturn($enabled);

        return $helper;
    }
}
