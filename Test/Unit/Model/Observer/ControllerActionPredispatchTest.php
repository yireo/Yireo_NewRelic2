<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Unit\Model\Observer;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer as CoreObserver;
use Magento\Framework\Registry;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\NewRelic2\Helper\Data;
use Yireo\NewRelic2\Model\Observer\ControllerActionPredispatch;
use Yireo\NewRelic2\Model\Service\Agent;

class ControllerActionPredispatchTest extends TestCase
{
    private Agent&MockObject $agent;
    private Data&MockObject $helper;

    protected function setUp(): void
    {
        $this->agent = $this->createMock(Agent::class);
        $this->helper = $this->createMock(Data::class);
    }

    public function testNothingHappensWhenModuleIsDisabled(): void
    {
        $this->helper->method('isEnabled')->willReturn(false);
        $this->agent->expects($this->never())->method('setAppName');
        $this->agent->expects($this->never())->method('setNameTransaction');

        $this->createObserver()->execute($this->getObserver());
    }

    public function testAppNameAndLicenseAreTrimmedAndSent(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('getAppName')->willReturn(" app \n");
        $this->helper->method('getLicense')->willReturn("\tlicense ");
        $this->helper->method('isUseXmit')->willReturn(true);
        $this->agent->expects($this->once())->method('setAppName')->with('app', 'license', true);

        $this->createObserver()->execute($this->getObserver());
    }

    public function testTransactionIsNotNamedWithoutControllerTracking(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('isTrackController')->willReturn(false);
        $this->agent->expects($this->never())->method('setNameTransaction');

        $this->createObserver()->execute($this->getObserver());
    }

    public function testTransactionIsNamedWithFullActionName(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('isTrackController')->willReturn(true);
        $this->agent->expects($this->once())->method('setNameTransaction')->with('catalog/product/view');

        $request = $this->createMock(Http::class);
        $request->method('getFullActionName')->with('/')->willReturn('catalog/product/view');
        $request->method('getActionName')->willReturn('view');

        $this->createObserver($request)->execute($this->getObserver());
    }

    public function testTransactionIsNamedWithRouteForGenericRequests(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('isTrackController')->willReturn(true);
        $this->agent->expects($this->once())->method('setNameTransaction')->with('cms/index');

        $request = $this->createMock(RequestInterface::class);
        $request->method('getModuleName')->willReturn('cms');
        $request->method('getActionName')->willReturn('index');

        $this->createObserver($request)->execute($this->getObserver());
    }

    public function testControllerWithoutGetRequestIsSupported(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('isTrackController')->willReturn(true);
        $this->agent->expects($this->once())->method('setNameTransaction')->with('loki/index/configure');

        $request = $this->createMock(Http::class);
        $request->method('getFullActionName')->with('/')->willReturn('loki/index/configure');

        $action = $this->createMock(ActionInterface::class);
        $observer = new CoreObserver(['event' => new Event(['controller_action' => $action])]);

        $this->createObserver($request)->execute($observer);
    }

    private function getObserver(): CoreObserver
    {
        return new CoreObserver(['event' => new Event(['controller_action' => $this->createMock(Action::class)])]);
    }

    private function createObserver(?RequestInterface $request = null): ControllerActionPredispatch
    {
        return new ControllerActionPredispatch(
            $this->agent,
            $this->helper,
            $request ?? $this->createMock(Http::class),
            $this->createMock(StoreManagerInterface::class),
            $this->createMock(Session::class),
            $this->createMock(Registry::class),
            $this->createMock(LoggerInterface::class)
        );
    }
}
