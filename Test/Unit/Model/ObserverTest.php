<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Unit\Model;

use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\Observer as CoreObserver;
use Magento\Framework\Registry;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\NewRelic2\Helper\Data;
use Yireo\NewRelic2\Model\Observer;
use Yireo\NewRelic2\Model\Service\Agent;

class ObserverTest extends TestCase
{
    public function testNothingIsLoggedWithoutDebug(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('debug');

        $this->createObserver(false, $logger)->debug('foo', ['bar']);
    }

    public function testMessageAndVariablesAreLoggedWithDebug(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('debug')
            ->with('NewRelic2 observer: foo' . var_export(['bar'], true));

        $this->createObserver(true, $logger)->debug('foo', ['bar']);
    }

    private function createObserver(bool $debug, LoggerInterface $logger): Observer
    {
        $helper = $this->createMock(Data::class);
        $helper->method('isDebug')->willReturn($debug);

        return new class(
            $this->createMock(Agent::class),
            $helper,
            $this->createMock(RequestInterface::class),
            $this->createMock(StoreManagerInterface::class),
            $this->createMock(Session::class),
            $this->createMock(Registry::class),
            $logger
        ) extends Observer {
            public function execute(CoreObserver $observer)
            {
                return $this;
            }
        };
    }
}
