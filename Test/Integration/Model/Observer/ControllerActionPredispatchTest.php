<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Integration\Model\Observer;

use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\ConfigInterface as EventConfig;
use Magento\Framework\Event\Observer as CoreObserver;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\NewRelic2\Helper\Data;
use Yireo\NewRelic2\Model\Observer\ControllerActionPredispatch;
use Yireo\NewRelic2\Model\Service\Agent;

class ControllerActionPredispatchTest extends TestCase
{
    /**
     * @magentoAppArea frontend
     */
    public function testObserverIsRegisteredInFrontend(): void
    {
        $this->assertObserverIsRegistered();
    }

    /**
     * @magentoAppArea adminhtml
     */
    public function testObserverIsRegisteredInAdmin(): void
    {
        $this->assertObserverIsRegistered();
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     * @magentoConfigFixture current_store newrelic2/settings/appname app
     * @magentoConfigFixture current_store newrelic2/settings/xmit 1
     */
    public function testAppNameWithDecryptedLicenseAndTransactionAreSent(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $encrypted = $objectManager->get(EncryptorInterface::class)->encrypt('plain-license');
        $objectManager->get(MutableScopeConfigInterface::class)
            ->setValue('newrelic2/settings/license', $encrypted, ScopeInterface::SCOPE_STORE, 'default');

        $agent = $this->createMock(Agent::class);
        $agent->expects($this->once())->method('setAppName')->with('app', 'plain-license', true);
        $agent->expects($this->once())->method('setNameTransaction')->with('catalog/product/view');

        $observer = $objectManager->create(
            ControllerActionPredispatch::class,
            ['agent' => $agent, 'request' => $this->getRequest()]
        );
        $observer->execute($this->getObserver());
    }

    /**
     * @magentoAppArea adminhtml
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     * @magentoConfigFixture current_store newrelic2/settings/appname app
     */
    public function testAdminRequestIsTracked(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->assertTrue($objectManager->get(Data::class)->isAdmin());

        $agent = $this->createMock(Agent::class);
        $agent->expects($this->once())->method('setAppName');
        $agent->expects($this->once())->method('setNameTransaction')->with('catalog/product/view');

        $observer = $objectManager->create(
            ControllerActionPredispatch::class,
            ['agent' => $agent, 'request' => $this->getRequest()]
        );
        $observer->execute($this->getObserver());
    }

    private function assertObserverIsRegistered(): void
    {
        $observers = Bootstrap::getObjectManager()->get(EventConfig::class)
            ->getObservers('controller_action_predispatch');

        $this->assertArrayHasKey('yireo_newrelic2_controller_action_predispatch', $observers);
        $this->assertSame(
            ControllerActionPredispatch::class,
            ltrim($observers['yireo_newrelic2_controller_action_predispatch']['instance'], '\\')
        );
    }

    private function getRequest(): Http
    {
        $request = Bootstrap::getObjectManager()->create(Http::class);
        $request->setRouteName('catalog');
        $request->setControllerName('product');
        $request->setActionName('view');

        return $request;
    }

    private function getObserver(): CoreObserver
    {
        $action = $this->createMock(ActionInterface::class);

        return new CoreObserver(['event' => new Event(['controller_action' => $action])]);
    }
}
