<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Integration\Controller;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\TestFramework\TestCase\AbstractController;
use Yireo\NewRelic2\Test\Integration\RecordsAgentCalls;

/**
 * @magentoAppArea frontend
 */
class FrontendDispatchTest extends AbstractController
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
     * @magentoConfigFixture current_store newrelic2/settings/appname newrelic2-test
     */
    public function testPageIsTrackedAsTransaction(): void
    {
        $this->dispatch('customer/account/login');

        $this->assertSame([['customer/account/login']], $this->getAgentCalls('setNameTransaction'));
        $this->assertSame('newrelic2-test', $this->getAgentCalls('setAppName')[0][0] ?? null);

        $parameters = $this->getCustomParameters();
        $this->assertSame('Magento_Customer', $parameters['magento_controller'] ?? null);
        $this->assertSame('customer/account/login', $parameters['magento_request'] ?? null);
        $this->assertArrayHasKey('magento_store_id', $parameters);
        $this->assertArrayNotHasKey('magento_customer_id', $parameters);
        $this->assertSame([], $this->getAgentCalls('setUserAttributes'));
    }

    /**
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     * @magentoConfigFixture current_store newrelic2/settings/send_customer_id 1
     * @magentoConfigFixture current_store newrelic2/settings/real_user_monitoring 1
     */
    public function testGuestIsSentAsCustomerIdWhenEnabled(): void
    {
        $this->dispatch('customer/account/login');

        $this->assertSame('guest', $this->getCustomParameters()['magento_customer_id'] ?? null);
        $this->assertSame([['guest', '', '']], $this->getAgentCalls('setUserAttributes'));
    }

    /**
     * @magentoConfigFixture current_store newrelic2/settings/enabled 0
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     */
    public function testNothingIsTrackedWhenDisabled(): void
    {
        $this->dispatch('customer/account/login');

        $this->assertSame([], $this->agentCalls);
    }

    /**
     * @magentoConfigFixture current_store newrelic2/settings/enabled 1
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     * @magentoDbIsolation disabled
     */
    public function testProductIsSentOnProductPage(): void
    {
        $product = $this->_objectManager->get(ProductRepositoryInterface::class)->get('simple');
        $this->dispatch('catalog/product/view/id/' . $product->getId());

        $this->assertSame([['catalog/product/view']], $this->getAgentCalls('setNameTransaction'));

        $parameters = $this->getCustomParameters();
        $this->assertSame('simple', $parameters['magento_product_sku'] ?? null);
        $this->assertEquals($product->getId(), $parameters['magento_product_id'] ?? null);
        $this->assertSame($product->getName(), $parameters['magento_product_name'] ?? null);
    }
}
